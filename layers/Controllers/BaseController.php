<?php

namespace Layers\Controllers;

use Core\Request;
use Core\Response;
use Core\Auth\Auth;
use Core\Auth\Permission;

/**
 * Class BaseController
 * Purpose: Provides common functionality shared across all controllers.
 * Problem it solves: Eliminates code duplication by centralizing response helpers,
 * validation, and authorization methods.
 * Internal working explanation: All controllers extend this class to inherit
 * JSON response methods, input validation, and permission checking.
 */
abstract class BaseController
{
    protected ?Auth $auth = null;
    protected ?Permission $permission = null;

    public function setAuth(Auth $auth): void
    {
        $this->auth = $auth;
    }

    public function setPermission(Permission $permission): void
    {
        $this->permission = $permission;
    }

    /**
     * Return a JSON success response.
     */
    protected function jsonSuccess(mixed $data = null, string $message = 'Success', int $status = 200): Response
    {
        return Response::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * Return a JSON error response.
     */
    protected function jsonError(string $message = 'Error', int $status = 400, array $errors = []): Response
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];
        if (!empty($errors)) {
            $payload['errors'] = $errors;
        }
        return Response::json($payload, $status);
    }

    /**
     * Validate request input against rules.
     * Purpose: Provides basic input validation.
     * Problem it solves: Ensures data integrity before processing.
     * Internal working explanation: Checks required fields, types, and formats.
     * Returns array of errors or empty array if valid.
     */
    protected function validate(Request $request, array $rules): array
    {
        $errors = [];
        $input = $request->allInput();

        foreach ($rules as $field => $ruleSet) {
            $fieldRules = is_string($ruleSet) ? explode('|', $ruleSet) : $ruleSet;

            foreach ($fieldRules as $rule) {
                $error = $this->checkRule($field, $input[$field] ?? null, $rule);
                if ($error) {
                    $errors[$field][] = $error;
                }
            }
        }

        return $errors;
    }

    /**
     * Check a single validation rule.
     */
    protected function checkRule(string $field, mixed $value, string $rule): ?string
    {
        $parts = explode(':', $rule);
        $ruleName = $parts[0];
        $param = $parts[1] ?? null;

        return match ($ruleName) {
            'required' => ($value === null || $value === '') ? "{$field} is required." : null,
            'string' => (!is_string($value) && $value !== null) ? "{$field} must be a string." : null,
            'numeric' => (!is_numeric($value) && $value !== null) ? "{$field} must be numeric." : null,
            'integer' => (!is_int($value) && !ctype_digit((string)$value) && $value !== null) ? "{$field} must be an integer." : null,
            'email' => ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) ? "{$field} must be a valid email." : null,
            'min' => ($value !== null && strlen((string)$value) < (int)$param) ? "{$field} must be at least {$param} characters." : null,
            'max' => ($value !== null && strlen((string)$value) > (int)$param) ? "{$field} must not exceed {$param} characters." : null,
            default => null,
        };
    }

    /**
     * Authorize the current user for a permission.
     */
    protected function authorize(string $permissionName): void
    {
        if ($this->auth && $this->permission) {
            $user = $this->auth->user();
            if ($user) {
                $this->permission->authorize($user, $permissionName);
            } else {
                throw new \RuntimeException('Unauthorized', 401);
            }
        }
    }
}
