<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestEmail extends Command
{
    protected $signature = 'email:test {destinataire?}';
    protected $description = 'Envoie un email de test pour vérifier la configuration SMTP';

    public function handle(): int
    {
        $adresse = $this->argument('destinataire') ?? config('mail.from.address');

        $this->info('Serveur     : ' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port'));
        $this->info('Identifiant : ' . config('mail.mailers.smtp.username'));

        try {
            Mail::raw('Test Dëkkal : si vous lisez ce message, l\'envoi fonctionne.', function ($m) use ($adresse) {
                $m->to($adresse)->subject('Test d\'envoi Dëkkal');
            });

            $this->info("ENVOI OK : email envoyé à $adresse");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error(get_class($e) . ' : ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
