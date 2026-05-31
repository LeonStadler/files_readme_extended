<?php

return [
	'routes' => [
		['name' => 'config#getConfig', 'url' => '/config', 'verb' => 'GET'],
		['name' => 'config#resetConfig', 'url' => '/config/reset', 'verb' => 'POST'],
		['name' => 'config#setConfig', 'url' => '/config', 'verb' => 'POST'],
		['name' => 'config#addFileName', 'url' => '/config/filenames/{zone}/{file}', 'verb' => 'PUT'],
		['name' => 'config#removeFileName', 'url' => '/config/filenames/{zone}/{file}', 'verb' => 'DELETE'],
		['name' => 'config#moveFileName', 'url' => '/config/filenames/{zone}/{file}/move/{direction}', 'verb' => 'PATCH'],
		['name' => 'config#setFileNameHidden', 'url' => '/config/filenames/{zone}/{file}/hidden/{allowHidden}', 'verb' => 'PATCH'],
		['name' => 'config#setFileNameIgnoreCase', 'url' => '/config/filenames/{zone}/{file}/ignorecase/{ignoreCase}', 'verb' => 'PATCH'],
	],
];
