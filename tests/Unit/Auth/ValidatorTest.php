<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Core\Validator;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Validator rules (NFR-2, Table 7, Table 9). Owner: Ahmed. */
final class ValidatorTest extends TestCase
{
    private function errors(array $data, array $rules, ?PDO $db = null): array
    {
        $v = new Validator($data, $rules, $db);
        $v->passes();
        return $v->errors();
    }

    public function testRequiredRejectsEmptyAndSpacesOnly(): void
    {
        $errors = $this->errors(['title' => '   ', 'description' => ''], ['title' => 'required', 'description' => 'required']);
        $this->assertSame('Title is required.', $errors['title']);
        $this->assertSame('Description is required.', $errors['description']);
    }

    public function testValidDataPassesAndIsTrimmed(): void
    {
        $v = new Validator(['name' => '  Sara Ahmed  ', 'role' => 'Tester'], ['name' => 'required|min:3|max:60', 'role' => 'required|in:Developer,Tester']);
        $this->assertTrue($v->passes());
        $this->assertSame('Sara Ahmed', $v->validated()['name']);
    }

    /** @return array<string, array{string, string, bool}> */
    public static function ruleCases(): array
    {
        return [
            'email ok'          => ['email', 'name@company.com', true],
            'email no tld'      => ['email', 'name@company', false],
            'min too short'     => ['min:3', 'ab', false],
            'max ok'            => ['max:5', 'abcde', true],
            'max too long'      => ['max:5', 'abcdef', false],
            'in ok'             => ['in:Low,High', 'High', true],
            'in not in list'    => ['in:Low,High', 'Urgent', false],
            'date ok'           => ['date', '2026-12-18', true],
            'date impossible'   => ['date', '2026-02-30', false],
            'int ok'            => ['int', '42', true],
            'int decimal'       => ['int', '4.2', false],
            'between inside'    => ['between:1,25', '25', true],
            'between outside'   => ['between:1,25', '26', false],
            'not_past past'     => ['not_past', '2000-01-01', false],
        ];
    }

    #[DataProvider('ruleCases')]
    public function testSingleRules(string $rule, string $value, bool $valid): void
    {
        $this->assertSame($valid, (new Validator(['field' => $value], ['field' => $rule]))->passes());
    }

    public function testNullableSkipsOtherRulesWhenEmpty(): void
    {
        $this->assertTrue((new Validator(['deadline' => ''], ['deadline' => 'nullable|date|not_past']))->passes());
    }

    public function testMatchesComparesWithOtherField(): void
    {
        $errors = $this->errors(['password' => 'Secret123', 'password_confirmation' => 'Secret124'],
            ['password_confirmation' => 'matches:password']);
        $this->assertSame('Password confirmation does not match.', $errors['password_confirmation']);
    }

    public function testPasswordsAreNotTrimmed(): void
    {
        // " Secret12" has a leading space; trimming would silently change the password
        $v = new Validator(['password' => ' Secret12'], ['password' => 'required|password']);
        $this->assertTrue($v->passes());
        $this->assertSame(' Secret12', $v->validated()['password']);
    }

    public function testUniqueAndExistsUseTheDatabase(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, status TEXT)');
        $db->exec("INSERT INTO users (id, email, status) VALUES (1, 'admin@bugtracker.dev', 'Active'), (2, 'old@bugtracker.dev', 'Inactive')");

        $this->assertSame('This email is already in use.', $this->errors(['email' => 'ADMIN@bugtracker.dev'], ['email' => 'unique:users,email'], $db)['email']);
        $this->assertSame([], $this->errors(['email' => 'admin@bugtracker.dev'], ['email' => 'unique:users,email,1'], $db), 'own record is ignored');
        $this->assertSame([], $this->errors(['user_id' => '1'], ['user_id' => 'exists:users,id,status,Active'], $db));
        $this->assertArrayHasKey('user_id', $this->errors(['user_id' => '2'], ['user_id' => 'exists:users,id,status,Active'], $db));
    }

    public function testCustomLabelsAndMessages(): void
    {
        $v = new Validator(['project_id' => ''], ['project_id' => 'required'], null, [], ['project_id.required' => 'Please select a project.']);
        $v->passes();
        $this->assertSame('Please select a project.', $v->errors()['project_id']);
    }
}
