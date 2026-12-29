<?php

namespace App\Providers;

use App\Models\Asset;
use App\Models\DocumentRegister;
use App\Models\Email;
use App\Models\Intern;
use App\Models\InvitationLetter;
use App\Models\InvitationRecipient;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoProject;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\TtoVenture;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Carbon::setLocale('tr');
        setlocale(LC_TIME, 'tr_TR.UTF-8', 'tr_TR', 'turkish');
        Schema::defaultStringLength(191);

        Relation::morphMap([
            'personel' => Personnel::class,
            'stajyer' => Intern::class,
            'demirbas' => Asset::class,
            'email' => Email::class,
            'resmi_yazi' => OfficialCorrespondence::class,
            'evrak' => DocumentRegister::class,
            'davet' => InvitationLetter::class,
            'davetli' => InvitationRecipient::class,
            'egitim' => TtoTraining::class,
            'destek' => TtoSupportRequest::class,
            'girisimcilik' => TtoVenture::class,
            'usi' => TtoCollaboration::class,
            'fsmh' => TtoIpRecord::class,
            'proje' => TtoProject::class,
        ]);

        // Modül yetkileri ("document-studio.view", "audit.view-all" gibi) merkezi olarak RBAC üzerinden çözülür.
        Gate::before(function (?User $user, string $ability) {
            if (! $user || ! preg_match('/^[a-z_-]+(\.[a-z_-]+)+$/', $ability)) {
                return null;
            }

            return $user->hasPermission($ability) ? true : false;
        });
    }
}
