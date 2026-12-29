<?php

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\View;
use Tests\Feature\Forum\ForumTestCase;

abstract class AdminTestCase extends ForumTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(__DIR__.'/views');
    }
}
