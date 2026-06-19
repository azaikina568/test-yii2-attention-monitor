<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\migrations;

use yii\db\Migration;

class M260618090100CreateAttentionObservationTable extends Migration
{
    private const TABLE = '{{%attention_observation}}';
    private const SESSION_TABLE = '{{%attention_session}}';

    public function safeUp(): void
    {
        $this->createTable(self::TABLE, [
            'id' => $this->bigPrimaryKey(),
            'session_id' => $this->integer()->notNull(),
            'offset_ms' => $this->integer()->unsigned()->notNull(),
            'state' => $this->string(16)->notNull(),
            'created_at' => $this->dateTime()->notNull(),
        ], $this->tableOptions());

        $this->createIndex(
            'uniq-attention_observation-session_offset',
            self::TABLE,
            ['session_id', 'offset_ms'],
            true
        );

        $this->addForeignKey(
            'fk-attention_observation-session_id',
            self::TABLE,
            'session_id',
            self::SESSION_TABLE,
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown(): void
    {
        $this->dropForeignKey('fk-attention_observation-session_id', self::TABLE);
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
