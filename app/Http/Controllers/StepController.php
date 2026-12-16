<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Step;
use Illuminate\Http\RedirectResponse;

class StepController extends Controller
{
    /**
     * Toggle the completion state of the given step.
     */
    public function update(Step $step): RedirectResponse
    {
        // TODO: authorize that the step belongs to the current user.
        $step->update(['completed' => ! $step->completed]);

        return back();
    }
}
