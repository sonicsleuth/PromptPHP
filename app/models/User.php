<?php if (!defined('BASE_PATH')) exit('No direct script access allowed');

/**
 * USER MODEL
 * The sample data Model. Copy its structure when you create a new Model.
 *
 * AI GUIDANCE
 * - Purpose: reads the "users" table (id, username, password, role), which Migration::createUserTable() creates.
 * - Load it in a Controller with $this->model('User'). Do not use "new User()", because the file is not autoloaded.
 * - Keep the name singular. A Controller named "User" would collide with this class, so the Controller is "Users".
 * - Put user queries here, one public method per query, and have Controllers call those methods.
 * - Pass values as bound parameters: $this->selectOne('users', 'id = :id', [':id' => $id]).
 * - Never build SQL by joining in values that came from a request.
 * - See /app/models/README.md for the rules shared by every Model.
 */
class User extends Model
{
    /**
     * @return array
     * Return all Users, or an empty array if there are none or the users table does not exist.
     * See /app/core/Model.php for available methods to interact with the database.
     *
     * AI GUIDANCE
     * - The password column is left out on purpose. Do not add it, and do not change the column list to '*'.
     * - To check a login, write a separate method that selects the password hash for one user, and compare it with
     *   password_verify().
     * - An SQL error also returns an empty array, so an empty result does not prove that the table is empty.
     * - There is no limit on the number of records. Add a LIMIT, using selectExtended(), for large tables.
     */
    public function getUsers(): array
    {
        return $this->select('users', '', [], 'id, username, role') ?: [];
    }

}