<?php

namespace App\Services\Enterprise;

use App\Models\User;

/**
 * Gerçek Graph Tabanlı İş Akışı Çalışma Zamanı Motoru (Aşama 3.6).
 * - Güvenli allowlist tabanlı koşul değerlendirici (eval() KESİNLİKLE yok)
 * - Grafik yapısal doğrulama (unique ID, start/end, erişilebilirlik, döngü kontrolü)
 * - Çalışma zamanı edge + koşullu dallanma yürütme
 * - Düğüm bazlı rol ve atanan kullanıcı yetkilendirmesi
 * - İzole simülasyon (DB veya bildirim yan etkisi yok)
 */
class WorkflowGraphEngine
{
    public const ALLOWED_NODE_TYPES = [
        'start', 'end', 'action', 'wait', 'notify', 'record_create', 'record_update',
        'approve_manager', 'approve_unit', 'approve_multi', 'approve_seq', 'approve_parallel', 'reject', 'revision_request',
        'cond_yesno', 'cond_amount', 'cond_doc_type', 'cond_role', 'cond_date', 'cond_module', 'cond_custom',
        'mod_egitim', 'mod_destek', 'mod_girisimcilik', 'mod_usi', 'mod_fsmh', 'mod_demirbas', 'mod_finans', 'mod_ik', 'mod_proje', 'mod_studyo',
    ];

    public const ALLOWED_CONDITION_FIELDS = [
        'tutar', 'amount', 'module', 'modul', 'role', 'rol', 'doc_type', 'belge_turu',
        'priority', 'oncelik', 'status', 'durum', 'days', 'gun', 'approved', 'onay',
    ];

    /** @return array{valid: bool, errors: string[], problem_nodes: string[], problem_edges: string[]} */
    public function validateGraph(array $graph, bool $strictForPublish = false): array
    {
        $nodes = $graph['nodes'] ?? [];
        $edges = $graph['edges'] ?? [];
        $errors = [];
        $problemNodes = [];
        $problemEdges = [];

        if (! is_array($nodes) || count($nodes) < 2) {
            return ['valid' => false, 'errors' => ['İş akışı en az 2 düğüm (Başlangıç ve Bitiş) içermelidir.'], 'problem_nodes' => [], 'problem_edges' => []];
        }

        $nodeMap = [];
        $startNodes = [];
        $endNodes = [];

        foreach ($nodes as $idx => $n) {
            $id = trim((string) ($n['id'] ?? ''));
            $type = (string) ($n['type'] ?? '');
            if ($id === '') {
                $errors[] = 'Düğüm #'.($idx + 1).' için geçerli bir ID tanımlı değil.';
                continue;
            }
            if (isset($nodeMap[$id])) {
                $errors[] = "Mükerrer düğüm ID'si tespit edildi: {$id}";
                $problemNodes[] = $id;
            }
            $nodeMap[$id] = $n;

            if (! in_array($type, self::ALLOWED_NODE_TYPES, true)) {
                $errors[] = "Desteklenmeyen düğüm tipi ({$type}): {$id}";
                $problemNodes[] = $id;
            }
            if ($type === 'start') {
                $startNodes[] = $id;
            }
            if ($type === 'end') {
                $endNodes[] = $id;
            }
        }

        if (count($startNodes) === 0) {
            $errors[] = 'İş akışı en az bir Başlangıç düğümü içermelidir.';
        }
        if (count($endNodes) === 0) {
            $errors[] = 'İş akışı en az bir Bitiş düğümü içermelidir.';
        }

        $adj = [];
        foreach ($edges as $idx => $e) {
            $eid = (string) ($e['id'] ?? 'edge_'.$idx);
            $from = trim((string) ($e['from'] ?? ''));
            $to = trim((string) ($e['to'] ?? ''));
            if ($from === '' || $to === '') {
                $errors[] = "Boş bağlantı (from/to eksik): {$eid}";
                $problemEdges[] = $eid;
                continue;
            }
            if (! isset($nodeMap[$from]) || ! isset($nodeMap[$to])) {
                $errors[] = "Geçersiz düğüme işaret eden bağlantı ({$from} → {$to}): {$eid}";
                $problemEdges[] = $eid;
                continue;
            }
            if ($from === $to) {
                $errors[] = "Kendine dönen sonsuz döngü bağlantısı yasaktır: {$from}";
                $problemEdges[] = $eid;
                $problemNodes[] = $from;
                continue;
            }
            $adj[$from][] = $to;
        }

        // Erişilebilirlik kontrolü (Start'tan BFS)
        if ($strictForPublish && ! empty($startNodes)) {
            $reachable = [];
            $queue = $startNodes;
            foreach ($startNodes as $s) {
                $reachable[$s] = true;
            }
            while (! empty($queue)) {
                $curr = array_shift($queue);
                foreach ($adj[$curr] ?? [] as $nxt) {
                    if (! isset($reachable[$nxt])) {
                        $reachable[$nxt] = true;
                        $queue[] = $nxt;
                    }
                }
            }
            foreach (array_keys($nodeMap) as $nid) {
                if (! isset($reachable[$nid])) {
                    $errors[] = "Başlangıçtan erişilemeyen düğüm: {$nid} (".($nodeMap[$nid]['label'] ?? $nid).')';
                    $problemNodes[] = $nid;
                }
            }
        }

        // Otomatik düğümler arasında sonsuz döngü kontrolü (DFS)
        $state = []; // 0=unvisited, 1=visiting, 2=done
        $hasAutoCycle = false;
        $dfs = function (string $u) use (&$dfs, &$state, $adj, $nodeMap, &$hasAutoCycle, &$problemNodes): void {
            $state[$u] = 1;
            foreach ($adj[$u] ?? [] as $v) {
                // Onay/revizyon insan etkileşimli geri dönüşlerine izin ver; yalnızca saf otomatik döngüleri engelle
                $vType = (string) ($nodeMap[$v]['type'] ?? '');
                $uType = (string) ($nodeMap[$u]['type'] ?? '');
                $isHumanBreak = $this->isHumanApprovalNode($nodeMap[$v] ?? []) || $uType === 'revision_request';
                if (($state[$v] ?? 0) === 1 && ! $isHumanBreak) {
                    $hasAutoCycle = true;
                    $problemNodes[] = $u;
                    $problemNodes[] = $v;
                } elseif (($state[$v] ?? 0) === 0) {
                    $dfs($v);
                }
            }
            $state[$u] = 2;
        };
        foreach (array_keys($nodeMap) as $nid) {
            if (($state[$nid] ?? 0) === 0) {
                $dfs($nid);
            }
        }
        if ($hasAutoCycle) {
            $errors[] = 'Otomatik düğümler arasında desteklenmeyen sonsuz döngü tespit edildi.';
        }

        return [
            'valid' => empty($errors),
            'errors' => array_values(array_unique($errors)),
            'problem_nodes' => array_values(array_unique($problemNodes)),
            'problem_edges' => array_values(array_unique($problemEdges)),
        ];
    }

    /** İnsan onayı / aksiyonu bekleyen düğüm mü? */
    public function isHumanApprovalNode(array $node): bool
    {
        $cat = (string) ($node['category'] ?? '');
        $type = (string) ($node['type'] ?? '');
        if ($type === 'reject' || $type === 'revision_request') {
            return false;
        }
        if ($cat === 'onay') {
            return true;
        }
        if ($cat === 'modul' && (! empty($node['config']['role_slug']) || ! empty($node['config']['assignee_id']))) {
            return true;
        }

        return false;
    }

    /**
     * Düğüm bazlı yetki, rol, atanan kullanıcı ve 4-göz doğrulaması.
     * Super Admin olmak 4-göz, assignee_id veya role_slug kısıtlarını otomatik olarak atlatmaz.
     *
     * @return array{allowed: bool, reason: string}
     */
    public function canUserActOnNode(User $user, array $node, int $startedBy): array
    {
        if (! $user->can('is_akisi.approve')) {
            return ['allowed' => false, 'reason' => 'İş akışı onay yetkiniz bulunmuyor.'];
        }

        if ($startedBy === $user->id && ! $user->hasExplicitPermission('is_akisi.self_approve')) {
            return ['allowed' => false, 'reason' => 'Kendi başlattığınız iş akışı adımını onaylayamazsınız (4-göz ilkesi).'];
        }

        $cfg = $node['config'] ?? [];
        $assigneeId = ! empty($cfg['assignee_id']) ? (int) $cfg['assignee_id'] : null;
        if ($assigneeId !== null && $assigneeId !== $user->id) {
            return ['allowed' => false, 'reason' => 'Bu onay adımı yalnızca atanan kullanıcı tarafından tamamlanabilir.'];
        }

        $requiredRole = trim((string) ($cfg['role_slug'] ?? ''));
        if ($requiredRole !== '') {
            $userRoleSlug = $user->role?->slug;
            if ($userRoleSlug !== $requiredRole) {
                return ['allowed' => false, 'reason' => "Bu adım yalnızca “{$requiredRole}” rolüne sahip yetkililer tarafından onaylanabilir."];
            }
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Belirtilen düğümden itibaren gerçek graph_json.edges üzerinde ilerler.
     *
     * @return array{next_node: ?array, terminal_status: ?string, trace: array<int, array<string, mixed>>, edges_taken: array<int, array<string, mixed>>}
     */
    public function advanceFrom(array $graph, string $fromNodeId, array $context = [], ?string $decision = null): array
    {
        $nodes = collect($graph['nodes'] ?? [])->keyBy('id');
        $edges = collect($graph['edges'] ?? []);

        $trace = [];
        $edgesTaken = [];
        $visited = [];

        $currentId = $fromNodeId;
        $firstHop = true;

        while ($currentId && count($trace) < 30) {
            $node = $nodes->get($currentId);
            if (! $node) {
                break;
            }

            if (! $firstHop) {
                $trace[] = [
                    'node_id' => $node['id'],
                    'label' => $node['label'] ?? $node['id'],
                    'type' => $node['type'] ?? 'action',
                    'reason' => 'Grafik geçişi',
                ];

                if (($node['type'] ?? '') === 'end') {
                    return [
                        'next_node' => $node,
                        'terminal_status' => 'onaylandi',
                        'trace' => $trace,
                        'edges_taken' => $edgesTaken,
                    ];
                }

                if (($node['type'] ?? '') === 'reject' || ($decision === 'reddet' && ($node['type'] ?? '') === 'notify')) {
                    return [
                        'next_node' => $node,
                        'terminal_status' => 'reddedildi',
                        'trace' => $trace,
                        'edges_taken' => $edgesTaken,
                    ];
                }

                if (($node['type'] ?? '') === 'revision_request') {
                    return [
                        'next_node' => $node,
                        'terminal_status' => 'revizyon_bekliyor',
                        'trace' => $trace,
                        'edges_taken' => $edgesTaken,
                    ];
                }

                if ($this->isHumanApprovalNode($node)) {
                    return [
                        'next_node' => $node,
                        'terminal_status' => null,
                        'trace' => $trace,
                        'edges_taken' => $edgesTaken,
                    ];
                }
            }

            $visitKey = $currentId.':'.($firstHop ? ($decision ?? 'auto') : 'auto');
            if (isset($visited[$visitKey])) {
                break;
            }
            $visited[$visitKey] = true;

            $outgoing = $edges->where('from', $currentId)->values();
            if ($outgoing->isEmpty()) {
                return [
                    'next_node' => $node,
                    'terminal_status' => $decision === 'reddet' ? 'reddedildi' : 'onaylandi',
                    'trace' => $trace,
                    'edges_taken' => $edgesTaken,
                ];
            }

            [$chosenEdge, $matchReason] = $this->selectOutgoingEdge($node, $outgoing->all(), $context, $firstHop ? $decision : null);
            $firstHop = false;

            if (! $chosenEdge) {
                if ($decision === 'revizyon') {
                    $revNode = $nodes->firstWhere('type', 'revision_request');
                    if ($revNode) {
                        return [
                            'next_node' => $revNode,
                            'terminal_status' => 'revizyon_bekliyor',
                            'trace' => $trace,
                            'edges_taken' => $edgesTaken,
                        ];
                    }
                }

                return [
                    'next_node' => $node,
                    'terminal_status' => $decision === 'reddet' ? 'reddedildi' : ($decision === 'revizyon' ? 'revizyon_bekliyor' : 'onaylandi'),
                    'trace' => $trace,
                    'edges_taken' => $edgesTaken,
                ];
            }

            $edgesTaken[] = [
                'edge_id' => $chosenEdge['id'] ?? null,
                'from' => $chosenEdge['from'],
                'to' => $chosenEdge['to'],
                'label' => $chosenEdge['label'] ?? '',
                'reason' => $matchReason,
            ];

            $currentId = (string) $chosenEdge['to'];
        }

        return [
            'next_node' => $nodes->get($currentId),
            'terminal_status' => null,
            'trace' => $trace,
            'edges_taken' => $edgesTaken,
        ];
    }

    /** İzole test simülasyonu (veritabanını veya bildirimleri değiştirmez). */
    public function simulate(array $graph, array $context = [], string $decision = 'onayla'): array
    {
        $validation = $this->validateGraph($graph, false);
        $nodes = collect($graph['nodes'] ?? [])->keyBy('id');
        $start = $nodes->firstWhere('type', 'start');
        if (! $start) {
            return [
                'ok' => false,
                'validation' => $validation,
                'path' => [],
                'edges_taken' => [],
                'terminal_status' => 'hata',
                'steps_count' => 0,
            ];
        }

        $path = [[
            'id' => $start['id'],
            'label' => $start['label'] ?? 'Başlangıç',
            'type' => 'start',
            'reason' => 'Başlangıç düğümü',
        ]];
        $allEdges = [];
        $currId = $start['id'];
        $terminal = null;
        $hops = 0;

        while ($currId && $hops < 15) {
            $hops++;
            $res = $this->advanceFrom($graph, $currId, $context, $hops === 1 ? null : $decision);
            foreach ($res['trace'] as $t) {
                $tNode = $nodes->get($t['node_id']);
                $reqRole = trim((string) ($tNode['config']['role_slug'] ?? ''));
                $simRole = trim((string) ($context['role'] ?? ''));
                $roleOk = ($reqRole === '' || $simRole === '' || $reqRole === $simRole);
                $path[] = [
                    'id' => $t['node_id'],
                    'label' => $t['label'],
                    'type' => $t['type'],
                    'reason' => $t['reason'],
                    'required_role' => $reqRole !== '' ? $reqRole : null,
                    'role_authorized' => $roleOk,
                ];
            }
            foreach ($res['edges_taken'] as $e) {
                $allEdges[] = $e;
            }
            if ($res['terminal_status'] !== null) {
                $terminal = $res['terminal_status'];
                break;
            }
            if (! $res['next_node'] || $res['next_node']['id'] === $currId) {
                break;
            }
            $currId = $res['next_node']['id'];
        }

        return [
            'ok' => $validation['valid'],
            'validation' => $validation,
            'path' => $path,
            'edges_taken' => $allEdges,
            'terminal_status' => $terminal ?? 'devam_ediyor',
            'steps_count' => count($path),
        ];
    }

    /**
     * Güvenli, allowlist tabanlı koşul ifade değerlendiricisi (eval() yok).
     * Desteklenen operatörler: ==, !=, >, >=, <, <=, AND, OR, (...)
     */
    public function evaluateCondition(string $expression, array $context): bool
    {
        $expr = trim($expression);
        if ($expr === '') {
            return false;
        }

        $tokens = $this->tokenize($expr);
        if ($tokens === null || empty($tokens)) {
            return false;
        }

        $pos = 0;
        $result = $this->parseOr($tokens, $pos, $context);
        if ($pos !== count($tokens)) {
            return false;
        }

        return (bool) $result;
    }

    /** @return array{0: ?array, 1: string} */
    private function selectOutgoingEdge(array $node, array $outgoing, array $context, ?string $decision): array
    {
        if (count($outgoing) === 1 && $decision === null) {
            return [$outgoing[0], 'Tek çıkış bağlantısı'];
        }

        // 1. Karar bazlı dallanma (onayla / reddet / revizyon)
        if ($decision !== null) {
            $keywords = match ($decision) {
                'reddet' => ['red', 'ret', 'iptal', 'hayır', 'hayir', 'reject'],
                'revizyon' => ['revizyon', 'düzeltme', 'duzeltme', 'iade'],
                default => ['onay', 'evet', 'kabul', 'approve', 'tamam'],
            };
            foreach ($outgoing as $e) {
                $lbl = mb_strtolower(trim((string) ($e['label'] ?? '')));
                foreach ($keywords as $kw) {
                    if ($lbl !== '' && str_contains($lbl, $kw)) {
                        return [$e, "Karar eşleşmesi ({$decision} → {$e['label']})"];
                    }
                }
            }
            if ($decision === 'onayla') {
                foreach ($outgoing as $e) {
                    if (trim((string) ($e['label'] ?? '')) === '') {
                        return [$e, 'Varsayılan onay akışı'];
                    }
                }
            }

            return [null, "Karar için uygun dal bulunamadı ({$decision})"];
        }

        // 2. Kenar üzerinde doğrudan ifade varsa değerlendir (ör: tutar > 50000, tutar <= 50000)
        foreach ($outgoing as $e) {
            $edgeCond = trim((string) ($e['condition'] ?? ''));
            $lbl = trim((string) ($e['label'] ?? ''));
            $expr = $edgeCond !== '' ? $edgeCond : (preg_match('/(==|!=|>=|<=|>|<|\bAND\b|\bOR\b)/i', $lbl) ? $lbl : '');
            if ($expr !== '' && $this->evaluateCondition($expr, $context)) {
                return [$e, "Koşul sağlandı: {$expr}"];
            }
        }

        // 3. Düğüm üzerinde koşul ifadesi varsa (Evet/Hayır dallanması)
        $nodeCond = trim((string) ($node['config']['condition'] ?? ''));
        if ($nodeCond !== '') {
            $passed = $this->evaluateCondition($nodeCond, $context);
            $want = $passed ? ['evet', 'true', 'doğru', 'dogru', 'uygun', 'üstü', 'ustu', '>'] : ['hayır', 'hayir', 'false', 'yanlış', 'yanlis', 'altı', 'alti', '<='];
            foreach ($outgoing as $e) {
                $lbl = mb_strtolower(trim((string) ($e['label'] ?? '')));
                foreach ($want as $w) {
                    if ($lbl !== '' && str_contains($lbl, $w)) {
                        return [$e, "Düğüm koşulu ({$nodeCond}) = ".($passed ? 'DOĞRU' : 'YANLIŞ')." → {$e['label']}"];
                    }
                }
            }

            return [$passed ? ($outgoing[0] ?? null) : ($outgoing[1] ?? $outgoing[0] ?? null), "Düğüm koşulu ({$nodeCond}) = ".($passed ? 'DOĞRU' : 'YANLIŞ')];
        }

        // 4. Modül / Belge türü etiket eşleştirmesi
        $modVal = mb_strtolower(trim((string) ($context['module'] ?? $context['modul'] ?? '')));
        $docVal = mb_strtolower(trim((string) ($context['doc_type'] ?? $context['belge_turu'] ?? '')));
        $normalize = static fn (string $s): string => str_replace(['ı', 'İ', 'ğ', 'ü', 'ş', 'ö', 'ç'], ['i', 'i', 'g', 'u', 's', 'o', 'c'], mb_strtolower($s));
        $normMod = $normalize($modVal);
        $normDoc = $normalize($docVal);

        foreach ($outgoing as $e) {
            $lbl = $normalize(trim((string) ($e['label'] ?? '')));
            if ($lbl === '') {
                continue;
            }
            if (($normMod !== '' && str_contains($lbl, $normMod)) || ($normDoc !== '' && str_contains($lbl, $normDoc))) {
                return [$e, "Modül/tür eşleşmesi → {$e['label']}"];
            }
        }

        // 5. Varsayılan: etiketsiz veya ilk dal
        foreach ($outgoing as $e) {
            if (trim((string) ($e['label'] ?? '')) === '') {
                return [$e, 'Varsayılan bağlantı'];
            }
        }

        return [$outgoing[0], 'İlk uygun bağlantı'];
    }

    /** @return ?array<int, array{type: string, value: string}> */
    private function tokenize(string $expr): ?array
    {
        $tokens = [];
        $len = strlen($expr);
        $i = 0;

        while ($i < $len) {
            $ch = $expr[$i];
            if (ctype_space($ch)) {
                $i++;
                continue;
            }
            if ($ch === '(') {
                $tokens[] = ['type' => 'LPAREN', 'value' => '('];
                $i++;
                continue;
            }
            if ($ch === ')') {
                $tokens[] = ['type' => 'RPAREN', 'value' => ')'];
                $i++;
                continue;
            }
            $two = substr($expr, $i, 2);
            if (in_array($two, ['==', '!=', '>=', '<='], true)) {
                $tokens[] = ['type' => 'OP', 'value' => $two];
                $i += 2;
                continue;
            }
            if ($two === '&&') {
                $tokens[] = ['type' => 'AND', 'value' => 'AND'];
                $i += 2;
                continue;
            }
            if ($two === '||') {
                $tokens[] = ['type' => 'OR', 'value' => 'OR'];
                $i += 2;
                continue;
            }
            if ($ch === '>' || $ch === '<') {
                $tokens[] = ['type' => 'OP', 'value' => $ch];
                $i++;
                continue;
            }
            if ($ch === '"' || $ch === "'") {
                $quote = $ch;
                $i++;
                $buf = '';
                while ($i < $len && $expr[$i] !== $quote) {
                    $buf .= $expr[$i];
                    $i++;
                }
                if ($i >= $len) {
                    return null;
                }
                $i++;
                $tokens[] = ['type' => 'STRING', 'value' => $buf];
                continue;
            }
            if (ctype_digit($ch) || ($ch === '-' && $i + 1 < $len && ctype_digit($expr[$i + 1]))) {
                $buf = $ch;
                $i++;
                while ($i < $len && (ctype_digit($expr[$i]) || $expr[$i] === '.')) {
                    $buf .= $expr[$i];
                    $i++;
                }
                $tokens[] = ['type' => 'NUMBER', 'value' => $buf];
                continue;
            }
            if (ctype_alpha($ch) || $ch === '_') {
                $buf = '';
                while ($i < $len && (ctype_alnum($expr[$i]) || $expr[$i] === '_' || $expr[$i] === '-')) {
                    $buf .= $expr[$i];
                    $i++;
                }
                $upper = strtoupper($buf);
                if ($upper === 'AND') {
                    $tokens[] = ['type' => 'AND', 'value' => 'AND'];
                } elseif ($upper === 'OR') {
                    $tokens[] = ['type' => 'OR', 'value' => 'OR'];
                } elseif ($upper === 'TRUE' || $upper === 'FALSE') {
                    $tokens[] = ['type' => 'BOOL', 'value' => $upper];
                } else {
                    $tokens[] = ['type' => 'IDENT', 'value' => strtolower($buf)];
                }
                continue;
            }

            // İzin verilmeyen karakter (ör: ; $ ` () kod enjeksiyonu) reddedilir
            return null;
        }

        return $tokens;
    }

    private function parseOr(array $tokens, int &$pos, array $ctx): bool
    {
        $left = $this->parseAnd($tokens, $pos, $ctx);
        while ($pos < count($tokens) && $tokens[$pos]['type'] === 'OR') {
            $pos++;
            $right = $this->parseAnd($tokens, $pos, $ctx);
            $left = $left || $right;
        }

        return $left;
    }

    private function parseAnd(array $tokens, int &$pos, array $ctx): bool
    {
        $left = $this->parsePrimary($tokens, $pos, $ctx);
        while ($pos < count($tokens) && $tokens[$pos]['type'] === 'AND') {
            $pos++;
            $right = $this->parsePrimary($tokens, $pos, $ctx);
            $left = $left && $right;
        }

        return $left;
    }

    private function parsePrimary(array $tokens, int &$pos, array $ctx): bool
    {
        if ($pos >= count($tokens)) {
            return false;
        }
        if ($tokens[$pos]['type'] === 'LPAREN') {
            $pos++;
            $val = $this->parseOr($tokens, $pos, $ctx);
            if ($pos < count($tokens) && $tokens[$pos]['type'] === 'RPAREN') {
                $pos++;
            }

            return $val;
        }

        $leftTok = $tokens[$pos++];
        if ($leftTok['type'] !== 'IDENT' || ! in_array($leftTok['value'], self::ALLOWED_CONDITION_FIELDS, true)) {
            return false;
        }
        if ($pos >= count($tokens) || $tokens[$pos]['type'] !== 'OP') {
            return false;
        }
        $op = $tokens[$pos++]['value'];
        if ($pos >= count($tokens)) {
            return false;
        }
        $rightTok = $tokens[$pos++];

        $actual = $this->resolveFieldValue($leftTok['value'], $ctx);
        $expected = match ($rightTok['type']) {
            'NUMBER' => (float) $rightTok['value'],
            'BOOL' => $rightTok['value'] === 'TRUE',
            'STRING', 'IDENT' => $rightTok['value'],
            default => null,
        };

        if (is_numeric($actual) && is_numeric($expected)) {
            $a = (float) $actual;
            $b = (float) $expected;

            return match ($op) {
                '==' => abs($a - $b) < 0.00001,
                '!=' => abs($a - $b) >= 0.00001,
                '>' => $a > $b,
                '>=' => $a >= $b,
                '<' => $a < $b,
                '<=' => $a <= $b,
                default => false,
            };
        }

        $aStr = mb_strtolower(trim((string) $actual));
        $bStr = mb_strtolower(trim((string) $expected));

        return match ($op) {
            '==' => $aStr === $bStr,
            '!=' => $aStr !== $bStr,
            default => false,
        };
    }

    private function resolveFieldValue(string $field, array $ctx): mixed
    {
        $aliases = [
            'tutar' => ['tutar', 'amount'],
            'amount' => ['amount', 'tutar'],
            'module' => ['module', 'modul'],
            'modul' => ['modul', 'module'],
            'role' => ['role', 'rol'],
            'rol' => ['rol', 'role'],
            'doc_type' => ['doc_type', 'belge_turu'],
            'belge_turu' => ['belge_turu', 'doc_type'],
            'priority' => ['priority', 'oncelik'],
            'oncelik' => ['oncelik', 'priority'],
            'status' => ['status', 'durum'],
            'durum' => ['durum', 'status'],
            'days' => ['days', 'gun'],
            'gun' => ['gun', 'days'],
            'approved' => ['approved', 'onay'],
            'onay' => ['onay', 'approved'],
        ];

        foreach ($aliases[$field] ?? [$field] as $key) {
            if (array_key_exists($key, $ctx)) {
                return $ctx[$key];
            }
        }

        return null;
    }
}
