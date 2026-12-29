<?php

namespace Tests\Feature\Community;

use Illuminate\Support\Facades\View;
use Tests\Feature\Forum\ForumTestCase;

abstract class CommunityTestCase extends ForumTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::addLocation(__DIR__.'/views');
    }
}
