<?php
/**
 * Default settings. Single build for all sites: the affiliate code lives in the DB option yaa_settings
 * (entered in the settings screen), never in the zip, so updates never touch it.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

return array(
	'code'         => '',        // empty = nothing is shown on the site.
	'enabled'      => 1,         // master switch.
	'intensity'    => 'medium',  // low | medium | high | max.
	'types_mode'   => 'auto',    // auto = by intensity, custom = the checkboxes below.
	'types'        => array( 'popup' => 1, 'bar' => 1, 'inline' => 1, 'side' => 1, 'grid' => 1 ),
	'create_pages' => 1,         // create the course pages when a code is saved for the first time.
	'auto_sync'    => 1,         // daily sync of new courses from tzedek.me.
	'menu_link'    => 1,         // add "קורסי AI" to the main menu.
	'auto_update'  => 1,         // install plugin updates automatically.
	'sl_mode'      => 'auto',    // sample lesson card: auto (follows tzedek.me's rollout switch) | on | off.
	'sl_position'  => 3,         // after paragraph N.
	'sl_course'    => '',        // '' = closest course to the post, else a fixed course slug.
	'lessons_enabled' => 1,      // 1.6.0: a page for every AI TV course and lesson (off for hosts in the feed's excludeHosts).
	'lessons_base' => 'ai-tv',   // URL base of those pages: /ai-tv/<course>/<lesson>/.
);
