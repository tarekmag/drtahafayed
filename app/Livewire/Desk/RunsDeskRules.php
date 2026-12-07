<?php

namespace App\Livewire\Desk;

use App\Services\Desk\DeskRuleException;
use Illuminate\Auth\Access\AuthorizationException;

trait RunsDeskRules
{
    protected function runDesk(callable $callback): bool
    {
        try {
            $callback();

            return true;
        } catch (DeskRuleException $exception) {
            $this->addError($exception->field, $exception->getMessage());
        } catch (AuthorizationException) {
            $this->addError('form', 'ليست لديك صلاحية هذا الإجراء.');
        }

        return false;
    }
}
