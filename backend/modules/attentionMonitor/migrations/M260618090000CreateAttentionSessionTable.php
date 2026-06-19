<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\migrations;

use yii\db\Migration;

class M260618090000CreateAttentionSessionTable extends Migration
{
    private const TABLE = '{{%attention_session}}';

    public function safeUp(): void
    {
        $this->createTable(self::TABLE, [
            'id' => $this->primaryKey(),
            'student_id' => $this->string(64)->notNull(),
            'status' => $this->string(16)->notNull()->defaultValue('active'),
            'started_at' => $this->dateTime()->notNull(),
            'ended_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->notNull(),
            'updated_at' => $this->dateTime()->notNull(),
        ], $this->tableOptions());

        $this->createIndex('idx-attention_session-student_id', self::TABLE, 'student_id');
        $this->createIndex('idx-attention_session-status', self::TABLE, 'status');
    }

    public function safeDown(): void
    {
        $this->dropTable(self::TABLE);
    }

    private function tableOptions(): ?string
    {
        if ($this->db->driverName === 'mysql') {
            return 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
        }

        return null;
    }
}
