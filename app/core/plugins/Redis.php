<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * An abstraction for REDIS - https://redis.io
 *
 * AI GUIDANCE
 * - The class is RedisModel, because Redis is the name of PHP's own class. Create it with "new RedisModel()".
 * - "new RedisModel()" throws a RuntimeException if it cannot connect. The details go to the PHP error log. Catch it when
 *   the page can work without the cache.
 * - get() returns false if the key does not exist. Compare with === false, because a stored value can be empty.
 * - Values are stored as text. Use json_encode() before set(), and json_decode($value, true) after get().
 * - A value stays until it is replaced or deleted, because set() has no expiry option.
 * - keys() reads every key and blocks the Redis server while it runs. Do not use it in a page on a busy site.
 * - Redis is a cache here. Keep the permanent copy of any data in the database.
 * - See /app/core/README.md for the other plugins, and /docs/redis for the documentation page.
 *
 * HOW TO USE:
 * // Create an instance of the Redis abstraction
 * $redis = new RedisModel();
 *
 * // Set a value in Redis
 * $redis->set('name', 'John Doe');
 *
 * // Get a value from Redis
 * $name = $redis->get('name');
 * echo $name; // Output: John Doe
 *
 * // Check if a key exists
 * if ($redis->exists('name')) {
 * echo 'Key exists!';
 * }
 *
 * // Delete a key
 * $redis->delete('name');
 */

class RedisModel {
    private $redis;
    private $host;
    private $port;

    public function __construct($host = REDIS_HOST, $port = REDIS_PORT)
    {
        $this->host = $host;
        $this->port = $port;
        $this->connect();
    }

    // Method to establish a connection to Redis
    public function connect()
    {
        try {
            $this->redis = new Redis();
            $this->redis->connect($this->host, $this->port);
        } catch (Exception $e) {
            error_log('Redis Model: Could not connect to Redis: ' . $e->getMessage());
            throw new RuntimeException('Could not connect to Redis.');
        }
    }

    // Create or Update a value in Redis
    public function set($key, $value)
    {
        return $this->redis->set($key, $value);
    }

    // Read a value from Redis
    public function get($key)
    {
        return $this->redis->get($key);
    }

    // Delete a value from Redis
    public function delete($key)
    {
        return $this->redis->del($key);
    }

    // Check if a key exists in Redis
    public function exists($key)
    {
        return $this->redis->exists($key);
    }

    // List all keys (optional helper method)
    public function keys($pattern = '*')
    {
        return $this->redis->keys($pattern);
    }
}
