<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Mail::extend('brevo', function (array $config = []) {
            return (new BrevoTransportFactory)->create(
                new Dsn(
                    'brevo+api',
                    'default',
                    $config['key'] ?? config('services.brevo.key')
                )
            );
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Reset Password Notification - WangjeeTime')
                ->text('emails.reset-password-plain', ['url' => $url]);
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');

            if (! $this->app->runningInConsole()) {
                $publicTarget = storage_path('app/public');
                $storageLink  = public_path('storage');

                File::ensureDirectoryExists($publicTarget . '/employee-photos');

                if (! file_exists($storageLink) && ! is_link($storageLink)) {
                    @symlink($publicTarget, $storageLink);
                }
            }
        }
    }
}
