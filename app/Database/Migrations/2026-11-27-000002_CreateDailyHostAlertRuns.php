<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDailyHostAlertRuns extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'notification_date' => ['type' => 'DATE', 'null' => false],
            'reference_date' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => false],
            'attempted_at' => ['type' => 'TIMESTAMP', 'null' => false],
            'sent_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'vm_count' => ['type' => 'INT', 'null' => false, 'default' => 0],
        ]);
        $this->forge->addKey('notification_date', true);
        $this->forge->createTable('daily_host_alert_runs', true);
    }

    public function down()
    {
        $this->forge->dropTable('daily_host_alert_runs', true);
    }
}
