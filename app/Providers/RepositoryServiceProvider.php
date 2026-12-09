<?php

namespace App\Providers;

use App\Repositories\Contracts\FacultyRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SemaRepositoryInterface;
use App\Repositories\Contracts\SemafRepositoryInterface;
use App\Repositories\Contracts\SettingRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\VoteRepositoryInterface;
use App\Repositories\Eloquent\EloquentFacultyRepository;
use App\Repositories\Eloquent\EloquentScheduleRepository;
use App\Repositories\Eloquent\EloquentSemaRepository;
use App\Repositories\Eloquent\EloquentSemafRepository;
use App\Repositories\Eloquent\EloquentSettingRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use App\Repositories\Eloquent\EloquentVoteRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FacultyRepositoryInterface::class, EloquentFacultyRepository::class);
        $this->app->bind(UserRepositoryInterface::class, EloquentUserRepository::class);
        $this->app->bind(ScheduleRepositoryInterface::class, EloquentScheduleRepository::class);
        $this->app->bind(SemaRepositoryInterface::class, EloquentSemaRepository::class);
        $this->app->bind(SemafRepositoryInterface::class, EloquentSemafRepository::class);
        $this->app->bind(VoteRepositoryInterface::class, EloquentVoteRepository::class);
        $this->app->bind(SettingRepositoryInterface::class, EloquentSettingRepository::class);
    }
}
