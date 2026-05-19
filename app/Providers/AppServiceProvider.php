<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Services\NotificationProviderResolver;
use App\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Domain\Contracts\NotificationProviderInterface;
use App\Domain\Contracts\NotificationRepositoryInterface;
use App\Infrastructure\Persistence\Repositories\EloquentIdempotencyRepository;
use App\Infrastructure\Persistence\Repositories\EloquentNotificationRepository;
use App\Infrastructure\Providers\Email\EmailProviderMock;
use App\Infrastructure\Providers\Sms\SmsProviderMock;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NotificationRepositoryInterface::class, EloquentNotificationRepository::class);
        $this->app->bind(IdempotencyRepositoryInterface::class, EloquentIdempotencyRepository::class);

        $this->app->tag([
            SmsProviderMock::class,
            EmailProviderMock::class,
        ], 'notification.providers');

        $this->app->singleton(NotificationProviderResolver::class, function ($app): NotificationProviderResolver {
            return new NotificationProviderResolver(
                $app->tagged('notification.providers'),
            );
        });

        $this->app->bind(SmsProviderMock::class, fn (): SmsProviderMock => new SmsProviderMock);
        $this->app->bind(EmailProviderMock::class, fn (): EmailProviderMock => new EmailProviderMock);
    }

    public function boot(): void
    {
        RateLimiter::for('notifications-send', function (Request $request) {
            return Limit::perMinute((int) config('app.rate_limit_notifications', 120))
                ->by($request->ip());
        });

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi): void {
                $openApi->secure(
                    SecurityScheme::http('bearer', 'JWT'),
                );
            });
    }
}
