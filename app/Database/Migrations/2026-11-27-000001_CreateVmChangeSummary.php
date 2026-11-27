<?php

namespace App\Database\Migrations;

use App\Libraries\VmChangeIndex;
use CodeIgniter\Database\Migration;

class CreateVmChangeSummary extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'reference_date' => ['type' => 'DATE', 'null' => false],
            'os_name' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => false],
            'change_type' => ['type' => 'VARCHAR', 'constraint' => 7, 'null' => false],
            'vm_count' => ['type' => 'BIGINT', 'null' => false],
        ]);
        $this->forge->addKey(['reference_date', 'os_name', 'change_type'], true);
        $this->forge->createTable('rvtools_vm_change_summary', true);
        (new VmChangeIndex($this->db))->rebuild();
    }

    public function down()
    {
        $this->forge->dropTable('rvtools_vm_change_summary', true);
    }
}
