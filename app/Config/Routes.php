<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Web::leads');
$routes->get('/leads-view', 'Web::leads');
$routes->get('/import-view', 'Web::import');

// API
$routes->resource('leads'); // Standard REST: GET /leads, PUT /leads/id
$routes->post('import/upload', 'Import::upload');
$routes->post('import/preview', 'Import::preview');
$routes->post('import/process', 'Import::process');
