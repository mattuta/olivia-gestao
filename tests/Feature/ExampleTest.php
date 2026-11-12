<?php

it('responde na página inicial', function () {
    $this->get('/')->assertOk();
});
