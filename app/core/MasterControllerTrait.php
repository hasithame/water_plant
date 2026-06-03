<?php

declare(strict_types=1);

namespace App\Core;

trait MasterControllerTrait
{
    protected function respondValidationError(array $errors, string $redirectPath): void
    {
        if ($this->isAjax()) {
            $this->view->json(['success' => false, 'errors' => $errors], 422);
        }
        set_old_input($_POST);
        flash('error', implode(' ', $errors));
        $this->redirect($redirectPath);
    }

    protected function respondSuccess(string $message, string $listPath): void
    {
        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => $message, 'redirect' => base_url($listPath)]);
        }
        flash('success', $message);
        $this->redirect($listPath);
    }
}
