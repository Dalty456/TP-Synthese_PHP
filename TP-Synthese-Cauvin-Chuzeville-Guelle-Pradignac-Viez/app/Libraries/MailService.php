<?php

namespace App\Libraries;

/**
 * Envoi des mails de l'application.
 *
 * Le corps de chaque mail est une vue de app/Views/emails : la mise en forme
 * ne se trouve plus dans les contrôleurs et toutes les données y sont
 * échappées.
 */
class MailService
{
    /**
     * Envoie un mail à partir d'une vue.
     *
     * @param string $view nom de la vue dans app/Views/emails (sans extension)
     *
     * @return bool false si l'envoi a échoué (l'erreur est journalisée)
     */
    public function send(?string $to, string $subject, string $view, array $data = []): bool
    {
        if ($to === null || $to === '') {
            return false;
        }

        $email = service('email', null, false);

        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage(view('emails/' . $view, $data));

        try {
            $sent = $email->send(false);
        } catch (\Throwable $e) {
            log_message('error', 'Envoi du mail « {subject} » impossible : {message}', [
                'subject' => $subject,
                'message' => $e->getMessage(),
            ]);

            return false;
        }

        if (! $sent) {
            log_message('error', 'Échec de l\'envoi du mail « {subject} » : {debug}', [
                'subject' => $subject,
                'debug'   => $email->printDebugger(['headers']),
            ]);
        }

        return $sent;
    }
}
