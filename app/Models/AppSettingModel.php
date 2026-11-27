<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

class AppSettingModel extends Model
{
    public const HOST_SECURITY_LINK_RVTOOLS_KEY = 'host_security_link_rvtools';
    public const AUTHENTICATED_REPORTS_KEY = 'authenticated_reports_enabled';
    public const AD_ENABLED_KEY = 'ad_enabled';
    public const AD_HOST_KEY = 'ad_host';
    public const AD_PORT_KEY = 'ad_port';
    public const AD_DOMAIN_KEY = 'ad_domain';
    public const SMTP_ENABLED_KEY = 'smtp_enabled';
    public const SMTP_HOST_KEY = 'smtp_host';
    public const SMTP_PORT_KEY = 'smtp_port';
    public const SMTP_CRYPTO_KEY = 'smtp_crypto';
    public const SMTP_USERNAME_KEY = 'smtp_username';
    public const SMTP_PASSWORD_KEY = 'smtp_password_encrypted';
    public const SMTP_FROM_EMAIL_KEY = 'smtp_from_email';
    public const SMTP_FROM_NAME_KEY = 'smtp_from_name';

    protected $table = 'app_settings';
    protected $primaryKey = 'setting_key';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'setting_key',
        'setting_value',
        'updated_at',
    ];

    public function hostSecurityLinkedToRvtools(): bool
    {
        return $this->boolValue(self::HOST_SECURITY_LINK_RVTOOLS_KEY);
    }

    public function setHostSecurityLinkedToRvtools(bool $enabled): void
    {
        $this->db->transStart();
        $this->setValue(self::HOST_SECURITY_LINK_RVTOOLS_KEY, $enabled ? '1' : '0');
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Não foi possível salvar o vínculo da coleta de segurança.');
        }
    }

    public function authenticatedReportsEnabled(): bool
    {
        return $this->boolValue(
            self::AUTHENTICATED_REPORTS_KEY,
            ENVIRONMENT === 'production',
        );
    }

    public function setAuthenticatedReportsEnabled(bool $enabled): void
    {
        $this->setValue(self::AUTHENTICATED_REPORTS_KEY, $enabled ? '1' : '0');
    }

    public function adConfiguration(): array
    {
        return [
            'enabled' => $this->boolValue(self::AD_ENABLED_KEY),
            'host' => $this->value(self::AD_HOST_KEY),
            'port' => (int) $this->value(self::AD_PORT_KEY, '636'),
            'domain' => $this->value(self::AD_DOMAIN_KEY),
        ];
    }

    public function setAdConfiguration(bool $enabled, string $host, int $port, string $domain): void
    {
        $this->db->transStart();
        $this->setValue(self::AD_ENABLED_KEY, $enabled ? '1' : '0');
        $this->setValue(self::AD_HOST_KEY, $host);
        $this->setValue(self::AD_PORT_KEY, (string) $port);
        $this->setValue(self::AD_DOMAIN_KEY, $domain);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Falha ao persistir a configuração do Active Directory.');
        }
    }

    public function smtpConfiguration(): array
    {
        return [
            'enabled' => $this->boolValue(self::SMTP_ENABLED_KEY),
            'host' => $this->value(self::SMTP_HOST_KEY),
            'port' => (int) $this->value(self::SMTP_PORT_KEY, '587'),
            'crypto' => $this->value(self::SMTP_CRYPTO_KEY, 'tls'),
            'username' => $this->value(self::SMTP_USERNAME_KEY),
            'password_encrypted' => $this->value(self::SMTP_PASSWORD_KEY),
            'from_email' => $this->value(self::SMTP_FROM_EMAIL_KEY),
            'from_name' => $this->value(self::SMTP_FROM_NAME_KEY, 'RVScope'),
        ];
    }

    public function setSmtpConfiguration(array $configuration): void
    {
        $this->db->transStart();
        $this->setValue(self::SMTP_ENABLED_KEY, $configuration['enabled'] ? '1' : '0');
        $this->setValue(self::SMTP_HOST_KEY, (string) $configuration['host']);
        $this->setValue(self::SMTP_PORT_KEY, (string) $configuration['port']);
        $this->setValue(self::SMTP_CRYPTO_KEY, (string) $configuration['crypto']);
        $this->setValue(self::SMTP_USERNAME_KEY, (string) $configuration['username']);
        if ((string) $configuration['password_encrypted'] !== '') {
            $this->setValue(self::SMTP_PASSWORD_KEY, (string) $configuration['password_encrypted']);
        }
        $this->setValue(self::SMTP_FROM_EMAIL_KEY, (string) $configuration['from_email']);
        $this->setValue(self::SMTP_FROM_NAME_KEY, (string) $configuration['from_name']);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Falha ao persistir a configuração SMTP.');
        }
    }

    public function missingHostAlertConfiguration(): array
    {
        return [
            'enabled' => $this->boolValue('missing_host_alert_enabled'),
            'recipient' => $this->value('administrator_email'),
            'time' => $this->value('missing_host_alert_time', '08:00'),
        ];
    }

    public function lastMissingHostAlertRun(): ?array
    {
        try {
            return $this->db->table('daily_host_alert_runs')->orderBy('notification_date', 'DESC')->limit(1)->get()->getRowArray();
        } catch (Throwable $exception) {
            return null;
        }
    }

    public function setMissingHostAlertConfiguration(bool $enabled, string $recipient, string $time): void
    {
        if (($recipient !== '' && filter_var($recipient, FILTER_VALIDATE_EMAIL) === false)
            || ($enabled && $recipient === '')
            || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time)) {
            throw new \InvalidArgumentException('Informe um e-mail de administrador válido e um horário entre 00:00 e 23:59.');
        }
        if ($recipient !== '' && ! \App\Libraries\InstanceEmailDomain::matches($recipient)) {
            throw new \InvalidArgumentException('O e-mail do administrador deve pertencer ao domínio padrão configurado para esta instância.');
        }
        $this->db->transStart();
        $this->setValue('missing_host_alert_enabled', $enabled ? '1' : '0');
        $this->setValue('administrator_email', $recipient);
        $this->setValue('missing_host_alert_time', $time);
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Não foi possível salvar o alerta diário.');
        }
    }

    public function emailTestConfiguration(): array
    {
        return [
            'port' => (int) $this->value('email_test_port', $this->value(self::SMTP_PORT_KEY, '587')),
            'crypto' => $this->value('email_test_crypto', $this->value(self::SMTP_CRYPTO_KEY, 'tls')),
            'interval_seconds' => (int) $this->value('email_test_interval_seconds', (string) \App\Libraries\EmailTestUsage::DEFAULT_INTERVAL_SECONDS),
            'username' => $this->value('email_test_username'),
            'password_encrypted' => $this->value('email_test_password_encrypted'),
            'recipients' => $this->value('email_test_recipients'),
            'subject' => $this->value('email_test_subject', '[TESTE DE ENVIO] - RVScope'),
            'body' => $this->value('email_test_body', "Este é um e-mail automático de teste, enviado por meio do RVScope.\n\nEsta mensagem tem como único objetivo validar o funcionamento do sistema de envio de e-mails e não requer nenhuma ação por parte do destinatário.\n\nCaso você tenha recebido esta mensagem por engano, pedimos a gentileza de desconsiderá-la.\n\nAtenção: esta é uma conta de envio automático e não recebe respostas. Mensagens encaminhadas para este endereço não serão lidas nem processadas."),
        ];
    }

    public function setEmailTestConfiguration(array $configuration): void
    {
        $this->db->transStart();
        foreach (['port', 'crypto', 'interval_seconds', 'username', 'recipients', 'subject', 'body'] as $field) {
            $this->setValue('email_test_' . $field, (string) $configuration[$field]);
        }
        if ($configuration['password_encrypted'] !== '') {
            $this->setValue('email_test_password_encrypted', $configuration['password_encrypted']);
        }
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Não foi possível salvar a configuração do teste.');
        }
    }

    public function value(string $key, string $default = ''): string
    {
        try {
            $setting = $this->find($key);
        } catch (Throwable $exception) {
            log_message('warning', 'Configuração da aplicação indisponível: {message}', [
                'message' => $exception->getMessage(),
            ]);
            return $default;
        }

        return is_array($setting)
            ? (string) ($setting['setting_value'] ?? $default)
            : $default;
    }

    private function boolValue(string $key, bool $default = false): bool
    {
        return filter_var($this->value($key, $default ? '1' : '0'), FILTER_VALIDATE_BOOL);
    }

    private function setValue(string $key, string $value): void
    {
        $data = [
            'setting_value' => $value,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if (is_array($this->find($key))) {
            $this->update($key, $data);
            return;
        }

        $this->insert([
            'setting_key' => $key,
            ...$data,
        ]);
    }
}
