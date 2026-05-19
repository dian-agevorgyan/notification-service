<?php

it('exposes health endpoint', function (): void {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertJsonStructure(['status', 'checks', 'timestamp']);
});
