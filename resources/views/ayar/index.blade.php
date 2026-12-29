@extends('layouts.app')
@section('title', 'Sistem Ayarları')
@section('content')
<x-page-header title="Sistem Ayarları" subtitle="Çalışma ortamı bilgileri (salt okunur)." />
<div class="card" style="max-width: 760px">
    <div class="card-body">
        <dl class="row meta-list mb-0">
            @foreach ($info as $k => $v)
                <dt class="col-sm-4">{{ $k }}</dt><dd class="col-sm-8">{{ $v }}</dd>
            @endforeach
        </dl>
    </div>
</div>
@endsection
