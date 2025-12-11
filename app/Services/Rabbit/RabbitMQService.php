<?php

namespace App\Services\Rabbit;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitMQService
{
    protected $connection;
    protected $channel;
    protected string $queue = 'contacts_queue';

    public function __construct()
    {
        $this->connection = new AMQPStreamConnection(
            config('rabbit.host'),
            config('rabbit.port'),
            config('rabbit.user'),
            config('rabbit.password')
        );

        $this->channel = $this->connection->channel();

        $this->channel->queue_declare(
            $this->queue,
            false,
            true,
            false,
            false
        );
    }

    public function publish(array $data)
    {
        $message = new AMQPMessage(
            json_encode($data),
            ['delivery_mode' => 2] // persistent
        );

        $this->channel->basic_publish($message, '', $this->queue);
    }

    public function consume(callable $callback)
    {
        $this->channel->basic_qos(null, 1, null);

        $this->channel->basic_consume(
            $this->queue,
            '',
            false,
            false,
            false,
            false,
            function ($msg) use ($callback) {
                $data = json_decode($msg->body, true);
                $callback($data);
                $msg->ack();
            }
        );

        while ($this->channel->is_consuming()) {
            $this->channel->wait();
        }
    }

    public function __destruct()
    {
        $this->channel->close();
        $this->connection->close();
    }
}
