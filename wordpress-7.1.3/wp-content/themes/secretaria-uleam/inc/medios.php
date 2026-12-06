<?php
// Filtros por tipo de archivo en Medios (lista y cuadrícula): PDF, Word, Excel, PowerPoint y comprimidos.
add_filter( 'post_mime_types', function ( $t ) {
	$o = array(
		'application/pdf' => array( 'PDF', 'Gestionar PDF', 'PDF <span class="count">(%s)</span>' ),
		'application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.oasis.opendocument.text,application/rtf' => array( 'Word', 'Gestionar Word', 'Word <span class="count">(%s)</span>' ),
		'application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.oasis.opendocument.spreadsheet,text/csv' => array( 'Excel', 'Gestionar Excel', 'Excel <span class="count">(%s)</span>' ),
		'application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation,application/vnd.oasis.opendocument.presentation' => array( 'PowerPoint', 'Gestionar PowerPoint', 'PowerPoint <span class="count">(%s)</span>' ),
		'application/zip,application/x-rar-compressed,application/x-7z-compressed,application/gzip' => array( 'Comprimidos', 'Gestionar comprimidos', 'Comprimidos <span class="count">(%s)</span>' ),
	);
	return $t + $o;
} );
