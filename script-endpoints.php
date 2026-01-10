<?php
require_once ABSPATH.'wp-admin'.DIRECTORY_SEPARATOR.'includes'.DIRECTORY_SEPARATOR.'user.php';
$GLOBALS['user_id'] = get_current_user_id();
require_once __DIR__ .DIRECTORY_SEPARATOR. 'templates'.DIRECTORY_SEPARATOR.'detect-language.php';

//First step : Fill up company id by the author
function fillUpCompany(){
    global $wpdb;

    // Remplir la colonne "company_id" par "author_id" si "company_id" nul
    //$sql = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}databank WHERE 1");
    $sql = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}databank WHERE state = 0");
    $courses = $wpdb->get_results($sql);
    // Make pagination
    $count = count($courses);
    define("STEP", 100);
    $number_iteration = intval(ceil($count / STEP));

    echo  "<h1 class='textOpleidRight text-center alert alert-success'>the number of iteration are [ 1 to => $number_iteration ]</h1>";
    $key = 1;
    if (isset($_GET['key'])) {
        if ( intval($_GET['key'])) {
            $key = intval($_GET['key']);
            if ($key > $number_iteration) {
                echo "<h1 class='textOpleidRight text-center alert alert-danger'>the key is not valid, key must not depass $number_iteration </h1>";
                return;
            }
        } else {
            echo "<h1 class='textOpleidRight text-center alert alert-danger'>the key is not valid, key must be a number </h1>";
            return;
        }
    }
    $star_index = ($key - 1) * STEP;
    for ($i = $star_index; ($i < $star_index + STEP && $i < $count) ; $i++) {
        $course = $courses[$i];

        if(!$course->company_id) {
            $author_id = $course->author_id;
            $id_course = $course->id;
            $author_company = get_field('company', 'user_' . $author_id);
            $company_id_for_this_author = $author_company[0]->ID;
            //update field company_id

            $sql = $wpdb->prepare("UPDATE {$wpdb->prefix}databank SET company_id = $company_id_for_this_author WHERE id = $id_course");
            $course_updated = $wpdb->get_results($sql); //
            echo "<h4>course $id_course id updated, company id is adding</h4>";
        }
    }
}

//Second step : Delete the extra-author useless
function refreshAuthor(){
    $authors = get_users (array(
        'role__in' => ['author']
    ));

    // Script to delete authors without course
    foreach($authors as $author) :
        // Trying to see if this user have one or more posts ?
        $posts = get_posts (
            array(
                'post_type' => ['post','course'],
                'author' => $author->ID
            )
        );
        //if not post for this author : this user is to deleate
        if (!$posts) {
            wp_delete_user($author->ID);
            echo "<h4>user $author->ID is deleted success...</h4>";
        }
    endforeach;
}

//Third step : Delete the extra-author useless [reviewed ]
/**
 * @return void
 */
function fillUpAuthor(){
    global $wpdb;

    //Remplir la colonne "author_id" par "company_id"
    $sql = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}databank WHERE state = 0");
    $courses = $wpdb->get_results($sql);

    // Make pagination
    $count = count($courses);
    define("STEP", 100);
    $number_iteration = intval(ceil($count / STEP));

    echo  "<h1 class='textOpleidRight text-center alert alert-success'>the number of iteration are [ 1 to => $number_iteration ]</h1>";
    $key = 1;
    if (isset($_GET['key'])) {
        if ( intval($_GET['key'])) {
            $key = intval($_GET['key']);
            if ($key > $number_iteration) {
                echo "<h1 class='textOpleidRight text-center alert alert-danger'>the key is not valid, key must not depass $number_iteration </h1>";
                return;
            }
        } else {
            echo "<h1 class='textOpleidRight text-center alert alert-danger'>the key is not valid, key must be a number </h1>";
            return;
        }
    }
    $star_index = ($key - 1) * STEP;
    for ($i = $star_index; ($i < $star_index + STEP && $i < $count) ; $i++) {
        $course = $courses[$i];
        $company = get_post($course->company_id);
        $id_company = $company->ID;

        //Get all users having in
        $users = get_users(array(
            'role__in'=>'author'
        ));
        $find_company = false;
        foreach ($users as $user):
            //$user_company_id = (get_field('company', 'user_' . $user->ID)) ? get_field('company', 'user_' . $user->ID)[0]->ID : 0;
            $user_company_id = get_field('company', 'user_' . $user->ID)[0]->ID;
            if ($user_company_id)
                if($id_company == $user_company_id):
                    $find_company = true;
                    // update the field author_id directly via sql request
                    $sql = $wpdb->prepare("UPDATE {$wpdb->prefix}databank SET author_id = $user_company_id WHERE id = $course->id");
                    if($wpdb->get_results($sql)); // apply the update
                        echo "<h4>course $course->id id updated for author_id via company_id</h4>";
                    //break on success
                    break;
                endif;
        endforeach;

        // Find the company ?
        //create a new user and mapping the current company 'id_company'
        if(!$find_company){
            $key = $company->post_name;
            $keys = array();
            $rand = random_int(0, 100000);
            if(strpos($key,' ')){
                $keys = explode(' ',$key);
                $email = $rand . $keys[0] . "@" . 'livelearn' . ".nl";
                $first_name = $keys[0];
                $last_name = $keys[1];
            }else{
                $email = $rand . $key . "@" . 'livelearn' . ".nl";
                $first_name = $key;
                $last_name = $key;
            }
            $login = 'user' . $rand;
            $password = "pass" . $rand;

            $userdata = array(
                'user_pass' => $password,
                'user_login' => $login,
                'user_email' => $email,
                'user_url' => 'https://livelearn.nl/inloggen/',
                'display_name' => $first_name,
                'first_name' => $first_name,
                'last_name' => $last_name,
                'role' => 'author'
            );
            $id_author =  wp_insert_user(wp_slash($userdata));
            update_field('company',$company ,'user_' . $user->ID);

            $sql = $wpdb->prepare("UPDATE {$wpdb->prefix}databank SET author_id = $id_author WHERE id = $course->id");
            if($wpdb->get_results($sql)); //
            echo "<h4>course $course->id id updated for author_id via company_id with new author generated !</h4>";
            //break on success
        }
    }
}

/**
 * @return void
 */
function updateLangaugeCourses()
{
    $args = array(
        'post_type' => array('course', 'post'),
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'order' => 'DESC',
    );
    $courses = get_posts($args);
    //pagination
    $count = count($courses);
    define("STEP", 50);
    $number_iteration = intval(ceil($count / STEP));

    echo  "<h1 class='textOpleidRight text-center alert alert-success'>the number of iteration are [ 1 to => $number_iteration ]</h1>";
    $key = 1;
    if (isset($_GET['key'])) {
        if ( intval($_GET['key'])) {
            $key = intval($_GET['key']);
            if ($key > $number_iteration) {
                echo "<h1 class='textOpleidRight text-center alert alert-danger'>the key is not valid, key must not depass $number_iteration </h1>";
                return;
            }
        } else {
            echo "<h1 class='textOpleidRight text-center alert alert-danger'>the key is not valid, key must be a number </h1>";
            return;
        }
    }
    $star_index = ($key - 1) * STEP;
    for ($i = $star_index; ($i < $star_index + STEP && $i < $count) ; $i++) {
        $course = $courses[$i];
        if(update_field('language', detectLanguage($course->post_title), $course->ID))
            echo '<h3>language added for :'.$course->post_title.' : '.$course->ID.'</h3>';
    }
}

/**
 * @return void
 * @url https://localhost:8888/livelearn/wp-json/custom/v1/delete-old-course-databank?key=1
 */
function delete_odl_courses_databank(){
    global $wpdb;
    $today = new DateTime();
    $table_databank = $wpdb->prefix . 'databank';
    $lastMonthTeamstample = $today->sub(new DateInterval('P1M'));
    $one_month_before = $lastMonthTeamstample->format('Y-m-d');
    $sql = $wpdb->prepare("DELETE FROM $table_databank WHERE created_at <'$one_month_before'");
    //$sql = $wpdb->prepare("SELECT * FROM $table_databank WHERE created_at <'$one_month_before'");
    $courses = $wpdb->get_results($sql);
    if ($courses){
        echo "<h1 class='textOpleidRight text-center alert alert-danger'>Old courses deleted ! ! !</h1>";
        return;
    }
}
function migration_episodes_video()
{
    $type = $_GET['type'] ?? 'Video';
    $page = $_GET['page'] ?? 1;

    $args = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'ordevalue'       => $type,
        'order' => 'DESC' ,
        'meta_key' => 'course_type',
        'meta_value' => $type,
        'posts_per_page' => 20,
        'paged' => $page,
    );
    $courses = get_posts($args);
    if($type == 'Video') {
        $fileName = get_stylesheet_directory() . "/db/video.json";
        $episodes = [];
        foreach ($courses as $course) {
            $course_type = get_field('course_type', $course->ID);
            if ($course_type != 'Video')
                continue;
            $videos = get_field('youtube_videos', $course->ID);
            foreach ($videos as $video) {
                $episodes[] = array(
                    'post_id' => $course->ID, // so not need to make post type
                    'episode_id'=>$video['id'],
                    'episode_title'=>$video['title'],
                    'episode_image'=>$video['thumbnail_url']
                );
            }
        }
        if($fileName){
            $message = "";
            $old_episodes_json = file_get_contents($fileName);
            $old_episodes_array = json_decode($old_episodes_json,true);
            if ($old_episodes_array)
                $episodes = array_merge($old_episodes_array,$episodes);

            $newJsonContent = json_encode( $episodes,JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
             $insert = file_put_contents($fileName,$newJsonContent);
            if ($insert) {
                $message = "content added successfully";
            } else {
                $message = "error content not added !";
            }
        }
    }
    $arg_paginated = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'ordevalue'       => $type,
        'order' => 'DESC' ,
        'meta_key' => 'course_type',
        'meta_value' => $type,
        'posts_per_page' => -1,
    );
    $count_all_course = count(get_posts($arg_paginated));
    $total_pages = ceil($count_all_course / 20);
    //numbers of pages
    $numbers_of_pages = range(1, $total_pages);
    return new WP_REST_Response( array(
        'all_videos_course' => $count_all_course,
        'pages' =>$numbers_of_pages,
        'message' =>$message
        ),201);

}

function migration_episodes_podcast(){
    $type = $_GET['type'] ?? 'Podcast';
    $page = $_GET['page'] ?? 1;

    $args = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'ordevalue'       => $type,
        'order' => 'DESC' ,
        'meta_key' => 'course_type',
        'meta_value' => $type,
        'posts_per_page' => 20,
        'paged' => $page,
    );
    $courses = get_posts($args);
        $fileName = get_stylesheet_directory() . "/db/podcast.json";
        $episodes = [];
        foreach ($courses as $course) {
            $course_type = get_field('course_type', $course->ID);
            if ($course_type != 'Podcast')
                continue;

            $podcasts = get_field('podcasts_index', $course->ID);
            if (!$podcasts)
                continue;

            foreach ($podcasts as $podcast) {

                $episodes[] = array(
                    'post_id' => $course->ID, // so not need to make post type
                    'episode_id'=> $podcast['podcast_url'],
                    'episode_image'=> $podcast['podcast_image'],
                    'episode_title'=> $podcast['podcast_title'],
                    'episode_description'=>$podcast['podcast_description'],
                    'episode_date' => $podcast['podcast_date'] ? : date('Y-m-d H:i:s'),
                );

            }
        }

        if($fileName){
            $message = "";
            $old_episodes_json = file_get_contents($fileName);
            $old_episodes_array = json_decode($old_episodes_json,true);
            if ($old_episodes_array)
                $episodes = array_merge($old_episodes_array,$episodes);

            $newJsonContent = json_encode( $episodes,JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
             $insert = file_put_contents($fileName,$newJsonContent);
            if ($insert) {
                $message = "content added successfully";
            } else {
                $message = "error content not added !";
            }
        }
    $arg_paginated = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'ordevalue'       => $type,
        'order' => 'DESC' ,
        'meta_key' => 'course_type',
        'meta_value' => $type,
        'posts_per_page' => -1,
    );
    $count_all_course = count(get_posts($arg_paginated));
    $total_pages = ceil($count_all_course / 20);
    //numbers of pages
    $numbers_of_pages = range(1, $total_pages);
    return new WP_REST_Response( array(
        'message' =>$message,
        'all_podcast_course' =>$count_all_course,
        'pages' => $numbers_of_pages,
        //'episodes' =>$episodes
    ),201);
}

/**
 * @description this function take id-course and
 * @param $id_course
 * @return bool
 */
/*
function save_podcast_in_json_file($id_course) : bool
{
    $postId = $id_course;
    $fileName = get_stylesheet_directory() . "/db/podcast.json";

    $apiKey = 'UQ9BK94AUNCCNCVVFRTZ';
    $apiSecret = 'teMYqdrBgamSWpVnd7q4WABSBBZz3j$^uVSWwHuH';
    $time = time();
    $hash = sha1($apiKey.$apiSecret.$time);
    $headers = [
        "User-Agent: LivelearPodcast",
        "X-Auth-Key: $apiKey",
        "X-Auth-Date: $time",
        "Authorization: $hash"
    ];
      $podcast_index = get_field('podcasts_index', $postId);
     if (!$podcast_index)
        return false;

    $feedid = get_field('origin_id',$postId);
    if (!$feedid)
        return false;

    // get courses in json file
    $episodes_json = file_get_contents($fileName)?:'';
    $episodes = json_decode($episodes_json,true)?:[];
    // filter by $postId
    $url_image_xml = get_field('url_image_xml',$postId);
        $filterEpisodes = $episodes ? array_filter($episodes,function ($episode) use ($postId){
            return $episode['post_id'] == $postId;
        }) : [];

    if ($filterEpisodes) {
        // $podcast_exist = array_values($filterEpisodes);
        $urlEpisodes = array_map(function ($episode){
           return  $episode['episode_id'];
        },$filterEpisodes);
        $urlEpisodes = array_values($urlEpisodes);

        $episodes = array_filter($episodes, function($episode) use ($urlEpisodes) {
            return !in_array($episode['episode_id'], $urlEpisodes);
        });
        // $count_episode_after = count($episodes);
    }

    $url = 'https://api.podcastindex.org/api/1.0/podcasts/byfeedid?id='.$feedid;

    $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL,$url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); //to disable secure of open ssl
        $response = curl_exec ($ch);
    curl_close ($ch);
    $data = (json_decode($response,TRUE));
    $url_to_get_audio = $data['feed']['url'];

    $xml = simplexml_load_file($url_to_get_audio);
    if($xml)
        foreach($xml->channel[0] as $pod) {
            if ($pod->enclosure->attributes())
            if($pod->enclosure->attributes()->url) {
                $description_podcast = (string)$pod->description;
                $title_podcast = (string)$pod->title;
                $mp3 = (string)$pod->enclosure->attributes()->url;
                $date =(string)$pod->pubDate;
                $image_audio = (string)$pod->children('itunes', true)->image->attributes()->href;

                    $podcast = $episodes ? array_filter($episodes,function ($episode) use ($mp3){
                        return $episode['episode_id'] == $mp3;
                    }) : [];

                if (!$podcast) {
                    $filterEpisodes[] = array(
                        'post_id' => intval($postId), // so not need to make post type
                        'episode_id' => $mp3,
                        'episode_image' => $image_audio ?: $url_image_xml,
                        'episode_title' => $title_podcast ?: '',
                        'episode_description' => $description_podcast ? substr($description_podcast, 0, 180) : '',
                        'episode_date' => $date ?: date('Y-m-d H:i:s'),
                    );
                }
            }
        }

    $filterEpisodes = array_values($filterEpisodes);
    $episodes = array_merge($filterEpisodes,$episodes);
    $newJsonContent = json_encode( $episodes,JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
    return file_put_contents($fileName,$newJsonContent);
}
*/
function save_podcast_in_json_file($id_course)
{
    $postId = $id_course;
    $fileName = get_stylesheet_directory() . "/db/podcast.json";

    // Vérifier que le dossier existe
    $dir = dirname($fileName);
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }

    $apiKey = 'UQ9BK94AUNCCNCVVFRTZ';
    $apiSecret = 'teMYqdrBgamSWpVnd7q4WABSBBZz3j$^uVSWwHuH';
    $time = time();
    $hash = sha1($apiKey . $apiSecret . $time);

    $headers = [
        "User-Agent: LivelearPodcast",
        "X-Auth-Key: $apiKey",
        "X-Auth-Date: $time",
        "Authorization: $hash"
    ];

    $podcast_index = get_field('podcasts_index', $postId);
    if (!$podcast_index) {
        error_log("❌ [Post $postId] Podcast index manquant");
        return ['status' => 'error', 'message' => 'Podcast index manquant'];
    }

    $feedid = get_field('origin_id', $postId);
    if (!$feedid) {
        error_log("❌ [Post $postId] Feed ID manquant");
        return ['status' => 'error', 'message' => 'Feed ID manquant'];
    }

    // Charger TOUS les épisodes du JSON
    $all_episodes = [];
    if (file_exists($fileName)) {
        $episodes_json = file_get_contents($fileName);
        $all_episodes = json_decode($episodes_json, true) ?: [];
        error_log("📂 [Post $postId] Fichier JSON chargé: " . count($all_episodes) . " épisodes au total");
    } else {
        error_log("📂 [Post $postId] Fichier JSON n'existe pas encore");
    }

    // Récupérer les episode_id existants pour CE post
    $existing_episode_ids = [];
    foreach ($all_episodes as $episode) {
        if ($episode['post_id'] == $postId) {
            $existing_episode_ids[] = $episode['episode_id'];
        }
    }
    error_log("📊 [Post $postId] Épisodes existants dans JSON: " . count($existing_episode_ids));

    $url_image_xml = get_field('url_image_xml', $postId);

    // Récupérer le feed depuis PodcastIndex API
    $url = 'https://api.podcastindex.org/api/1.0/podcasts/byfeedid?id=' . $feedid;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        error_log("❌ [Post $postId] Erreur cURL: " . curl_error($ch));
        curl_close($ch);
        return ['status' => 'error', 'message' => 'Erreur cURL'];
    }

    curl_close($ch);

    $data = json_decode($response, true);

    if (!isset($data['feed']['url'])) {
        error_log("❌ [Post $postId] URL du feed manquante dans la réponse API");
        return ['status' => 'error', 'message' => 'URL du feed manquante'];
    }

    $url_to_get_audio = $data['feed']['url'];
    error_log("🔗 [Post $postId] URL du feed RSS: $url_to_get_audio");

    // Charger le XML
    libxml_use_internal_errors(true);
    $xml = simplexml_load_file($url_to_get_audio);

    if (!$xml) {
        $errors = libxml_get_errors();
        error_log("❌ [Post $postId] Impossible de charger le XML");
        foreach ($errors as $error) {
            error_log("XML Error: " . $error->message);
        }
        libxml_clear_errors();
        return ['status' => 'error', 'message' => 'Erreur XML'];
    }

    // Compter les items dans le feed
    $total_items_in_feed = count($xml->channel[0]->item);
    error_log("📻 [Post $postId] Épisodes dans le feed RSS: $total_items_in_feed");

    // Parcourir le XML et détecter les NOUVEAUX épisodes
    $new_episodes_count = 0;
    $checked_count = 0;

    foreach($xml->channel[0]->item as $pod) {
        $checked_count++;

        if (!isset($pod->enclosure) || !$pod->enclosure->attributes()) {
            continue;
        }

        $mp3 = (string)$pod->enclosure->attributes()->url;

        if (!$mp3) continue;

        // Vérifier si cet épisode existe DÉJÀ
        if (in_array($mp3, $existing_episode_ids)) {
            // Épisode déjà existant
            continue;
        }

        // C'est un NOUVEAU épisode !
        $description_podcast = (string)$pod->description;
        $title_podcast = (string)$pod->title;
        $date = (string)$pod->pubDate;
        $image_audio = (string)$pod->children('itunes', true)->image->attributes()->href;

        $all_episodes[] = array(
            'post_id' => intval($postId),
            'episode_id' => $mp3,
            'episode_image' => $image_audio ?: $url_image_xml,
            'episode_title' => $title_podcast ?: '',
            'episode_description' => $description_podcast ? substr($description_podcast, 0, 180) : '',
            'episode_date' => $date ?: date('Y-m-d H:i:s'),
        );

        $new_episodes_count++;
        error_log("✨ [Post $postId] Nouvel épisode trouvé: $title_podcast");
    }

    error_log("🔍 [Post $postId] Vérifiés: $checked_count | Nouveaux: $new_episodes_count");

    // Si de nouveaux épisodes ont été ajoutés, sauvegarder
    if ($new_episodes_count > 0) {
        $newJsonContent = json_encode($all_episodes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $result = file_put_contents($fileName, $newJsonContent);

        if ($result !== false) {
            error_log("✅ [Post $postId] $new_episodes_count nouveau(x) épisode(s) ajouté(s) et sauvegardé(s)");
            return ['status' => 'success', 'new_episodes' => $new_episodes_count];
        } else {
            error_log("❌ [Post $postId] Erreur lors de la sauvegarde du fichier");
            return ['status' => 'error', 'message' => 'Erreur de sauvegarde'];
        }
    } else {
        error_log("ℹ️ [Post $postId] Aucun nouvel épisode trouvé");
        return ['status' => 'no_change', 'message' => 'Aucun nouvel épisode'];
    }
}

/*
function update_podcast_on_podcastindex() {
    $page = $_GET['page'] ?? 1;
    $type = 'Podcast';
    $post_per_page = 50;

    $args = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'ordevalue'       => $type,
        'order' => 'DESC' ,
        'meta_key' => 'course_type',
        'meta_value' => $type,
        'posts_per_page' => $post_per_page,
        'paged' => $page,
    );
    $courses = get_posts($args);
    $succes = 0;
    $fail = 0;
    $id_failed = [];
    foreach ($courses as $course) {

        if(save_podcast_in_json_file($course->ID))
            $succes = $succes + 1;
        else {
            $fail = $fail + 1;
            $id_failed[] = $course->ID;
        }
    }
    $arg_paginated = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'ordevalue'       => $type,
        'order' => 'DESC' ,
        'meta_key' => 'course_type',
        'meta_value' => $type,
        'posts_per_page' => -1,
    );
    $count_all_course = count(get_posts($arg_paginated));
    $total_pages = ceil($count_all_course / $post_per_page);
    //numbers of pages
    $numbers_of_pages = range(1, $total_pages);
    return new WP_REST_Response( array(
        'pages' => $numbers_of_pages,
        'courses_updated'=>array(
            'success'=>$succes,
            'failed'=>array(
                'score' =>$fail,
                'course_failed' => $id_failed
            )
        )
        //'courses' => $courses
    ));
}
*/
//
/*
function update_podcast_on_podcastindex()
{
    $page = $_GET['page'] ?? 1;
    $type = 'Podcast';
    $post_per_page = 50;

    $args = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC',
        'posts_per_page' => $post_per_page,
        'paged' => $page,
        'meta_query' => array(
            array(
                'key' => 'course_type',
                'value' => $type,
                'compare' => '='
            )
        )
    );

    $courses = get_posts($args);

    $with_new_episodes = 0;
    $no_changes = 0;
    $failed = 0;
    $id_failed = [];
    $id_with_new_episodes = [];
    $total_new_episodes = 0;

    foreach ($courses as $course) {
        $result = save_podcast_in_json_file($course->ID);
        if (is_array($result)) {
            if ($result['status'] === 'success') {
                $with_new_episodes++;
                $id_with_new_episodes[] = [
                    'post_id' => $course->ID,
                    'new_episodes' => $result['new_episodes']
                ];
                $total_new_episodes += $result['new_episodes'];
            } elseif ($result['status'] === 'no_change') {
                $no_changes++;
            } else {
                $failed++;
                $id_failed[] = [
                    'post_id' => $course->ID,
                    'error' => $result['message']
                ];
            }
        } else {
            // Ancien format (pour compatibilité)
            $failed++;
            $id_failed[] = ['post_id' => $course->ID, 'error' => 'Format de retour inconnu'];
        }
    }

    $arg_paginated = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC',
        'posts_per_page' => -1,
        'meta_query' => array(
            array(
                'key' => 'course_type',
                'value' => $type,
                'compare' => '='
            )
        ),
        'fields' => 'ids'
    );

    $count_all_course = count(get_posts($arg_paginated));
    $total_pages = ceil($count_all_course / $post_per_page);
    $numbers_of_pages = range(1, $total_pages);

    return new WP_REST_Response(array(
        'pages' => $numbers_of_pages,
        'summary' => array(
            'total_checked' => count($courses),
            'with_new_episodes' => $with_new_episodes,
            'total_new_episodes_added' => $total_new_episodes,
            'no_changes' => $no_changes,
            'failed' => $failed
        ),
        'details' => array(
            'posts_with_new_episodes' => $id_with_new_episodes,
            'posts_failed' => $id_failed
        )
    ));
}
*/
// La bonne fonctions :
/*
 * Met à jour les podcasts en vérifiant chaque cours de type "Podcast"
 * pour de nouveaux épisodes via l'API PodcastIndex et met à jour le fichier JSON.
 * Retourne un résumé des mises à jour effectuées.
 */
function update_podcast_on_podcastindex() {

    $page = $_GET['page'] ?? 1;
    $type = 'Podcast';
    $post_per_page = 10;

    $logFile = get_stylesheet_directory() . "/db/batch_update_log.txt";
    $log = function($msg) use ($logFile) {
        file_put_contents($logFile, date('H:i:s') . " - $msg\n", FILE_APPEND);
    };

    $log("=== DEBUT PAGE $page ===");

    $args = array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC',
        'posts_per_page' => $post_per_page,
        'paged' => $page,
        'meta_query' => array(
            array(
                'key' => 'course_type',
                'value' => $type,
                'compare' => '='
            )
        )
    );

    $courses = get_posts($args);
    $log("Posts: " . count($courses));

    $success = 0;
    $no_change = 0;
    $errors = 0;
    $details = [];

    $fileName = get_stylesheet_directory() . "/db/podcast.json";

    foreach ($courses as $course) {
        $result = process_single_podcast($course->ID, $fileName, $log);

        if ($result['status'] === 'success') {
            $success++;
            $log("Post " . $course->ID . ": OK");
        } elseif ($result['status'] === 'no_change') {
            $no_change++;
            $log("Post " . $course->ID . ": AUCUN CHANGEMENT");
        } else {
            $errors++;
            $log("Post " . $course->ID . ": ERREUR - " . $result['message']);
        }

        $details[] = $result;
    }

    $count_all = count(get_posts(array(
        'post_type' => 'course',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'meta_query' => array(
            array(
                'key' => 'course_type',
                'value' => $type,
                'compare' => '='
            )
        ),
        'fields' => 'ids'
    )));

    $total_pages = ceil($count_all / $post_per_page);

    $log("=== FIN - OK:$success AUCUN:$no_change ERR:$errors ===\n");

    return new WP_REST_Response(array(
        'page' => $page,
        'total_pages' => $total_pages,
        'pages' => range(1, $total_pages),
        'summary' => array(
            'checked' => count($courses),
            'success' => $success,
            'no_changes' => $no_change,
            'errors' => $errors
        ),
        'details' => $details
    ));
}
// Fonction HELPER qui fait le vrai travail
function process_single_podcast($post_id, $fileName, $log) {

    if (!file_exists($fileName)) {
        return ['post_id' => $post_id, 'status' => 'error', 'message' => 'Fichier manquant'];
    }

    $all_episodes = json_decode(file_get_contents($fileName), true);
    if (!$all_episodes) {
        $all_episodes = []; // Si vide ou null, initialiser tableau vide
    }

    $old_count = 0;
    foreach ($all_episodes as $ep) {
        if ($ep['post_id'] == $post_id) $old_count++;
    }

    $all_episodes = array_values(array_filter($all_episodes, function($ep) use ($post_id) {
        return $ep['post_id'] != $post_id;
    }));

    $feedid = get_field('origin_id', $post_id);
    if (!$feedid) {
        return ['post_id' => $post_id, 'status' => 'error', 'message' => 'origin_id manquant'];
    }

    $apiKey = 'UQ9BK94AUNCCNCVVFRTZ';
    $apiSecret = 'teMYqdrBgamSWpVnd7q4WABSBBZz3j$^uVSWwHuH';
    $time = time();
    $hash = sha1($apiKey . $apiSecret . $time);

    $headers = [
        "User-Agent: LivelearPodcast",
        "X-Auth-Key: $apiKey",
        "X-Auth-Date: $time",
        "Authorization: $hash"
    ];

    $url = 'https://api.podcastindex.org/api/1.0/podcasts/byfeedid?id=' . $feedid;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        curl_close($ch);
        return ['post_id' => $post_id, 'status' => 'error', 'message' => 'Erreur API'];
    }
    curl_close($ch);

    $data = json_decode($response, true);
    if (!isset($data['feed']['url'])) {
        return ['post_id' => $post_id, 'status' => 'error', 'message' => 'Pas URL'];
    }

    $feed_url = $data['feed']['url'];

    libxml_use_internal_errors(true);
    $context = stream_context_create(['http' => ['timeout' => 30, 'user_agent' => 'LivelearPodcast']]);

    $xml_content = @file_get_contents($feed_url, false, $context);
    if (!$xml_content) {
        return ['post_id' => $post_id, 'status' => 'error', 'message' => 'Erreur XML'];
    }

    $xml = simplexml_load_string($xml_content);
    if (!$xml) {
        return ['post_id' => $post_id, 'status' => 'error', 'message' => 'Parse XML'];
    }

    $items = $xml->channel[0]->item;
    $url_image = get_field('url_image_xml', $post_id);
    $new_count = 0;

    foreach ($items as $pod) {
        if (!isset($pod->enclosure) || !$pod->enclosure->attributes()) continue;

        $mp3 = (string)$pod->enclosure->attributes()->url;
        if (!$mp3) continue;

        $all_episodes[] = [
            'post_id' => intval($post_id),
            'episode_id' => $mp3,
            'episode_image' => ((string)$pod->children('itunes', true)->image->attributes()->href) ?: $url_image,
            'episode_title' => (string)$pod->title,
            'episode_description' => substr((string)$pod->description, 0, 180),
            'episode_date' => (string)$pod->pubDate ?: date('Y-m-d H:i:s'),
        ];

        $new_count++;
    }

    if ($new_count == 0) {
        return ['post_id' => $post_id, 'status' => 'no_change', 'message' => 'Aucun nouvel épisode'];
    }

    // Nettoyer les données SANS mb_convert_encoding
    foreach ($all_episodes as &$ep) {
        // Supprimer caractères de contrôle
        $ep['episode_title'] = preg_replace('/[\x00-\x1F\x7F]/u', '', $ep['episode_title']);
        $ep['episode_description'] = preg_replace('/[\x00-\x1F\x7F]/u', '', $ep['episode_description']);

        // Forcer UTF-8 propre avec iconv si disponible
        if (function_exists('iconv')) {
            $ep['episode_title'] = iconv('UTF-8', 'UTF-8//IGNORE', $ep['episode_title']);
            $ep['episode_description'] = iconv('UTF-8', 'UTF-8//IGNORE', $ep['episode_description']);
            $ep['episode_image'] = iconv('UTF-8', 'UTF-8//IGNORE', $ep['episode_image']);
            $ep['episode_id'] = iconv('UTF-8', 'UTF-8//IGNORE', $ep['episode_id']);
        }
    }
    unset($ep);

    $json = json_encode($all_episodes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE);

    if (!$json) {
        $json = json_encode($all_episodes, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_IGNORE);
    }

    if (!$json || file_put_contents($fileName, $json) === false) {
        return ['post_id' => $post_id, 'status' => 'error', 'message' => 'Sauvegarde'];
    }

    $all_episodes = json_decode(file_get_contents($fileName), true);
    $final = 0;
    foreach ($all_episodes as $ep) {
        if ($ep['post_id'] == $post_id) $final++;
    }

    return [
        'post_id' => $post_id,
        'status' => 'success',
        'before' => $old_count,
        'after' => $final,
        'added' => $new_count
    ];
}

function debug_podcast_feed($post_id = null, $return_data = false) {

    // Si pas de post_id, prendre depuis GET
    if (!$post_id) {
        $post_id = $_GET['post_id'] ?? null;
    }

    if (!$post_id) {
        if ($return_data) {
            return ['status' => 'error', 'message' => 'post_id requis'];
        }
        return new WP_REST_Response(['error' => 'post_id requis'], 400);
    }

    $fileName = get_stylesheet_directory() . "/db/podcast.json";
    $debug_info = [];

    // 1. Vérifier les champs ACF
    $podcast_index = get_field('podcasts_index', $post_id);
    $feedid = get_field('origin_id', $post_id);
    $url_image_xml = get_field('url_image_xml', $post_id);

    $debug_info['post_id'] = $post_id;
    $debug_info['acf_fields'] = [
        'podcasts_index' => $podcast_index,
        'origin_id' => $feedid,
        'url_image_xml' => $url_image_xml
    ];

    if (!$feedid) {
        $debug_info['status'] = 'error';
        $debug_info['message'] = 'origin_id manquant';

        if ($return_data) {
            return $debug_info;
        }

        echo "❌ ERREUR pour le post $post_id: origin_id manquant\n";
        die();
    }

    // 2. Vérifier le fichier JSON
    $episodes_in_json = 0;
    if (file_exists($fileName)) {
        $all_episodes = json_decode(file_get_contents($fileName), true) ?: [];
        $episodes_for_this_post = array_filter($all_episodes, function($ep) use ($post_id) {
            return $ep['post_id'] == $post_id;
        });
        $episodes_in_json = count($episodes_for_this_post);

        $debug_info['json_file'] = [
            'exists' => true,
            'total_episodes' => count($all_episodes),
            'episodes_for_this_post' => $episodes_in_json
        ];
    } else {
        $debug_info['json_file'] = [
            'exists' => false,
            'total_episodes' => 0,
            'episodes_for_this_post' => 0
        ];
    }

    // 3. Interroger l'API PodcastIndex
    $apiKey = 'UQ9BK94AUNCCNCVVFRTZ';
    $apiSecret = 'teMYqdrBgamSWpVnd7q4WABSBBZz3j$^uVSWwHuH';
    $time = time();
    $hash = sha1($apiKey . $apiSecret . $time);

    $headers = [
        "User-Agent: LivelearPodcast",
        "X-Auth-Key: $apiKey",
        "X-Auth-Date: $time",
        "Authorization: $hash"
    ];

    $url = 'https://api.podcastindex.org/api/1.0/podcasts/byfeedid?id=' . $feedid;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (!isset($data['feed']['url'])) {
        $debug_info['status'] = 'error';
        $debug_info['message'] = 'URL du feed manquante dans API';

        if ($return_data) {
            return $debug_info;
        }

        echo "❌ ERREUR pour le post $post_id: URL du feed manquante\n";
        die();
    }

    $feed_url = $data['feed']['url'];
    $debug_info['api_data'] = [
        'title' => $data['feed']['title'] ?? 'N/A',
        'total_episodes_count' => $data['feed']['episodeCount'] ?? 'N/A',
        'feed_url' => $feed_url
    ];

    // 4. Analyser le feed RSS XML
    libxml_use_internal_errors(true);
    $xml = simplexml_load_file($feed_url);

    if (!$xml) {
        $debug_info['status'] = 'error';
        $debug_info['message'] = 'Impossible de charger le XML';

        if ($return_data) {
            return $debug_info;
        }

        echo "❌ ERREUR pour le post $post_id: Impossible de charger le XML\n";
        die();
    }

    $items_in_feed = count($xml->channel[0]->item);
    $debug_info['rss_feed'] = [
        'items_count' => $items_in_feed
    ];

    // 5. Comparer avec le JSON
    if (file_exists($fileName)) {
        $all_episodes = json_decode(file_get_contents($fileName), true) ?: [];
        $existing_episode_ids = [];
        foreach ($all_episodes as $episode) {
            if ($episode['post_id'] == $post_id) {
                $existing_episode_ids[] = $episode['episode_id'];
            }
        }

        $new_episodes_count = 0;
        $existing_in_both = 0;
        $new_episodes_list = [];

        foreach($xml->channel[0]->item as $pod) {
            if (isset($pod->enclosure) && $pod->enclosure->attributes()) {
                $mp3 = (string)$pod->enclosure->attributes()->url;

                if (in_array($mp3, $existing_episode_ids)) {
                    $existing_in_both++;
                } else {
                    $new_episodes_count++;
                    $new_episodes_list[] = [
                        'title' => (string)$pod->title,
                        'date' => (string)$pod->pubDate,
                        'url' => $mp3
                    ];
                }
            }
        }

        $debug_info['comparison'] = [
            'episodes_already_in_json' => $existing_in_both,
            'new_episodes_detected' => $new_episodes_count,
            'new_episodes_list' => array_slice($new_episodes_list, 0, 3) // Seulement les 3 premiers
        ];

        if ($new_episodes_count > 0) {
            $debug_info['status'] = 'has_new_episodes';
        } else {
            $debug_info['status'] = 'no_new_episodes';
        }
    }

    // Si on veut juste les données (pour la boucle)
    if ($return_data) {
        return $debug_info;
    }

    // Sinon, afficher pour le debug visuel
    echo "🔍 DIAGNOSTIC POUR LE POST ID: $post_id\n";
    echo "═══════════════════════════════════════\n\n";

    echo "📋 CHAMPS ACF:\n";
    echo "  - podcasts_index: " . ($podcast_index ? "✅ " . $podcast_index : "❌ manquant") . "\n";
    echo "  - origin_id (feedid): " . ($feedid ? "✅ " . $feedid : "❌ manquant") . "\n";
    echo "  - url_image_xml: " . ($url_image_xml ? "✅ " . $url_image_xml : "❌ manquant") . "\n\n";

    echo "📂 FICHIER JSON:\n";
    echo "  - Épisodes pour ce post: $episodes_in_json\n\n";

    echo "🌐 API PODCASTINDEX:\n";
    echo "  - Titre: " . $debug_info['api_data']['title'] . "\n";
    echo "  - Total épisodes: " . $debug_info['api_data']['total_episodes_count'] . "\n";
    echo "  - URL feed: " . $feed_url . "\n\n";

    echo "📻 FEED RSS XML:\n";
    echo "  - Items dans le feed: $items_in_feed\n\n";

    echo "🔄 COMPARAISON:\n";
    echo "  - Déjà dans JSON: " . $debug_info['comparison']['episodes_already_in_json'] . "\n";
    echo "  - NOUVEAUX détectés: " . $debug_info['comparison']['new_episodes_detected'] . "\n\n";

    if ($debug_info['comparison']['new_episodes_detected'] > 0) {
        echo "✨ NOUVEAUX ÉPISODES:\n";
        foreach ($debug_info['comparison']['new_episodes_list'] as $i => $ep) {
            echo "  " . ($i + 1) . ". " . $ep['title'] . "\n";
        }
        if ($debug_info['comparison']['new_episodes_detected'] > 3) {
            echo "  ... et " . ($debug_info['comparison']['new_episodes_detected'] - 3) . " autres\n";
        }
    } else {
        echo "ℹ️ Aucun nouvel épisode\n";
    }

    die();
}

function get_video_episode()
{
    $id_course = $_GET['id_course'] ?? null;
    $page = $_GET['page'] ?? 1;
    if (!$id_course)
        return  new WP_REST_Response(['error'=>'you must put the id of course']);
    if(!get_post($id_course))
        return  new WP_REST_Response(['error'=>'id not correcte make sure the exist'],409);

    define("EPISODE_PER_PAGE", 10);
    $fileName = get_stylesheet_directory() . "/db/video.json";
    $episodes_json = file_get_contents($fileName);
        if($episodes_json)
            $episodes = json_decode($episodes_json,true);
        if ($episodes)
            $episodes = array_filter($episodes,function ($episode) use ($id_course){
                return $episode['post_id'] == $id_course;
            });
        //
    $offset = ($page -1 ) * EPISODE_PER_PAGE;
    $total_episodes = count($episodes);
    $episodes = array_slice($episodes,$offset,EPISODE_PER_PAGE);
    $total_pages = ceil($total_episodes / EPISODE_PER_PAGE);
    $pages = range(1, $total_pages);
        $episode_formated = [];
        if ($episodes)
            foreach ($episodes as $episode) {
                $episode_formated[] = [
                    'id' => $episode['episode_id'],
                    'title' => $episode['episode_title'],
                    'thumbnail_url' => $episode['episode_image']
                ];
            }
    $response = [
        'total_episodes' =>$total_episodes,
        'pages' =>$pages,
        'episodes'=>$episode_formated,
    ];
    $response = new WP_REST_Response([$response]);
    $response->set_status(200);
    return($response);
}

function get_podcast_episode()
{
    $id_course = $_GET['id_course'] ?? null;
    $page = $_GET['page'] ?? 1;
    $episodes = [];
    if (!$id_course)
        return  new WP_REST_Response(['error'=>'you must put the id of course']);
    if(!get_post($id_course))
        return  new WP_REST_Response(['error'=>'id not correcte make sure the exist'],409);

    define("EPISODE_PER_PAGE", 10);
    $fileName = get_stylesheet_directory() . "/db/podcast.json";
    $episodes_json = file_get_contents($fileName);
    if($episodes_json)
        $episodes = json_decode($episodes_json,true) ? : [];
        if ($episodes)
            $episodes = array_filter($episodes,function ($episode) use ($id_course){
                return $episode['post_id'] == $id_course;
            }); // recup just 20 premiers episodes

    $offset = ($page -1 ) * EPISODE_PER_PAGE;
    $total_episodes = count($episodes);
    $episodes = array_slice($episodes,$offset,EPISODE_PER_PAGE);
    $total_pages = ceil($total_episodes / EPISODE_PER_PAGE);
    $pages = range(1, $total_pages);

    $episode_formated = [];
   if (!empty($episodes)) {
       foreach ($episodes as $episode) {
           $episode_formated [] = [
               'podcast_url' => $episode['episode_id'],
               'podcast_image' => $episode['episode_image'],
               'podcast_title' => $episode['episode_title'],
               'podcast_description' => $episode['episode_description'],
               'podcast_date' => $episode['episode_date']
           ];
       }
   }
    $response = [
        'total_episodes' =>$total_episodes,
        'pages' =>$pages,
        'episodes'=>$episode_formated,
        'episodes_json'=>$episodes_json,
        '$fileName'=>$fileName
    ];
    $response = new WP_REST_Response([$response]);
    $response->set_status(200);
    return($response);
}



function get_full_categories($id_course):array
{
    $categories_to_return = [];
    $categories = wp_get_post_terms($id_course, 'course_category');
    foreach ($categories as $category) {
        $category->image = get_field('image','category_'.$category->term_id);
        $category->title_category = get_field('title_category','category_'.$category->term_id);
        $category->description_category = get_field('descriptor_category','category_'.$category->term_id);
        $category->partners_category = get_field('partners_category','category_'.$category->term_id);
        $category->banner_category = get_field('banner_category','category_'.$category->term_id);
        $category->subtopics = get_term_children(intval($category->term_id),'course_category');

        $categories_to_return[] = $category;
    }
    return $categories_to_return;
}

// link the right categories to courses without custom field 'categories' or 'category_xml'
function link_the_categories_courses()
{
    $page = $_GET['page'] ?? 1;
    $course_per_page = 800;
    $args = array(
        'post_type' => array('course','post'),
        'post_status' => 'publish',
        'posts_per_page' => $course_per_page,
        'order' => 'DESC' ,
        /*
        'meta_query'=>[
            [
                'key' => 'category_xml',
                'compare' => 'EXISTS',
            ],
            [
                'key' => 'categories',
                'compare' => 'EXISTS',
            ],
        ],
        */
        'paged' => $page,
    );
    $cousres_returned = [];
    $courses = get_posts($args);
    $total_number_course = 0;
    $number_course_valide = 0;
    foreach ($courses as $course){
        $categories_default = get_field('categories', $course->ID)?:[];
        $categories_xml = get_field('category_xml', $course->ID)?:[];
        $categories = array_merge($categories_default,$categories_xml);
        // just pour être sûre si entre les 2 vide c pour ça une seule condition est meilleur
        if (empty($categories))
            continue;

        $filtered_categories = array_filter($categories, function($category) {
            return !empty($category) && is_array($category) && isset($category['value']);
        }); 
        // recup the categories 
        $categories_ids = array_map(function($category) {
            return intval($category['value']);
        }, $filtered_categories);

        $cousres_returned[] = $course;
        if (wp_set_post_terms($course->ID, $categories_ids, 'course_category'))
            $number_course_valide++;

        $total_number_course++;
        $course->categories = get_full_categories($course->ID);
    }

    $args['posts_per_page'] = -1;
    unset($args['paged']); // to make all pages
    $count_all_course = count(get_posts($args));
    $total_pages = ceil($count_all_course / $course_per_page);
    //numbers of pages
    $numbers_of_pages = range(1, $total_pages);
    return new WP_REST_Response(
        array(
            'message'=> 'course applied' . $number_course_valide . '/' . $total_number_course,
            'count_all_course' => $count_all_course,
            'page'=> $numbers_of_pages,
            'courses' => $cousres_returned
        )
    );
}

/**
 * @description : clean categories,categories_xml,youtubes (episodes video), podcast_index
 */
function cleanMetaData()
{
    $page = $_GET['page'] ?? 1;
    $course_per_page = 800;
    $args = array(
        'post_type' => array('course','post'),
        'post_status' => 'publish',
        'posts_per_page' => $course_per_page,
        'order' => 'DESC',
        'paged' => $page,
    );
    $courses = get_posts($args);
    foreach ($courses as $key => $course) {
        $videos = get_field('youtube_videos', $course->ID);
        if($videos)
            update_field('youtube_videos', null ,$course->ID);

        $podcasts = get_field('podcasts_index', $course->ID);
        if($podcasts)
            update_field('podcasts_index', null ,$course->ID);


        $categories_default = get_field('categories', $course->ID);
        if ($categories_default) 
            update_field('categories', null ,$course->ID);

        $categories_xml = get_field('category_xml', $course->ID);
        if($categories_xml)
        update_field('category_xml', null ,$course->ID);

    }

    $args['posts_per_page'] = -1;
    unset($args['paged']); // to make all pages
    $count_all_course = count(get_posts($args));
    $total_pages = ceil($count_all_course / $course_per_page);
    //numbers of pages
    $numbers_of_pages = range(1, $total_pages);

}


function test_single_podcast() {
    // REMPLACE 17930 par un ID de post qui a origin_id = 1100308
    $post_id = $_GET['post_id'] ?? 17930;

    echo "<h1>TEST DU POST ID: $post_id</h1>";
    echo "<hr>";

    // 1. Vérifier origin_id
    $origin_id = get_field('origin_id', $post_id);
    echo "<h2>1. Origin ID</h2>";
    echo "Origin ID: <strong>$origin_id</strong><br>";

    if (!$origin_id) {
        echo "<span style='color:red'>❌ ORIGIN_ID MANQUANT - ARRÊT</span>";
        die();
    }

    // 2. Charger le JSON actuel
    $fileName = get_stylesheet_directory() . "/db/podcast.json";
    echo "<br><h2>2. Fichier JSON</h2>";

    if (file_exists($fileName)) {
        $all_episodes = json_decode(file_get_contents($fileName), true) ?: [];
        $episodes_for_this_post = array_filter($all_episodes, function($ep) use ($post_id) {
            return $ep['post_id'] == $post_id;
        });

        echo "Total épisodes dans JSON: <strong>" . count($all_episodes) . "</strong><br>";
        echo "Épisodes pour ce post: <strong>" . count($episodes_for_this_post) . "</strong><br>";

        if (count($episodes_for_this_post) > 0) {
            echo "<br><h3>Premiers 3 épisodes dans JSON:</h3>";
            $i = 1;
            foreach (array_slice($episodes_for_this_post, 0, 3) as $ep) {
                echo "$i. " . htmlspecialchars($ep['episode_title']) . "<br>";
                echo "   <small>" . htmlspecialchars($ep['episode_id']) . "</small><br>";
                $i++;
            }
        }

        // Créer un tableau des URLs existantes
        $existing_urls = array_column($episodes_for_this_post, 'episode_id');

    } else {
        echo "<span style='color:red'>Fichier n'existe pas</span><br>";
        $existing_urls = [];
    }

    // 3. Récupérer le feed RSS
    echo "<br><h2>3. Feed RSS</h2>";

    $apiKey = 'UQ9BK94AUNCCNCVVFRTZ';
    $apiSecret = 'teMYqdrBgamSWpVnd7q4WABSBBZz3j$^uVSWwHuH';
    $time = time();
    $hash = sha1($apiKey . $apiSecret . $time);

    $headers = [
        "User-Agent: LivelearPodcast",
        "X-Auth-Key: $apiKey",
        "X-Auth-Date: $time",
        "Authorization: $hash"
    ];

    $url = 'https://api.podcastindex.org/api/1.0/podcasts/byfeedid?id=' . $origin_id;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (!isset($data['feed']['url'])) {
        echo "<span style='color:red'>❌ Pas d'URL de feed</span>";
        die();
    }

    $feed_url = $data['feed']['url'];
    echo "URL du feed: <a href='$feed_url' target='_blank'>$feed_url</a><br>";

    // 4. Charger le XML
    libxml_use_internal_errors(true);
    $xml = simplexml_load_file($feed_url);

    if (!$xml) {
        echo "<span style='color:red'>❌ Impossible de charger le XML</span>";
        die();
    }

    $items = $xml->channel[0]->item;
    echo "Items dans le feed: <strong>" . count($items) . "</strong><br>";

    // 5. COMPARAISON DÉTAILLÉE
    echo "<br><h2>4. Comparaison</h2>";

    $nouveaux = 0;
    $existants = 0;
    $nouveaux_liste = [];

    foreach ($items as $item) {
        if (isset($item->enclosure) && $item->enclosure->attributes()) {
            $url_mp3 = (string)$item->enclosure->attributes()->url;
            $title = (string)$item->title;

            if (in_array($url_mp3, $existing_urls)) {
                $existants++;
            } else {
                $nouveaux++;
                if (count($nouveaux_liste) < 5) {
                    $nouveaux_liste[] = [
                        'title' => $title,
                        'url' => $url_mp3
                    ];
                }
            }
        }
    }

    echo "Épisodes déjà dans JSON: <strong style='color:orange'>$existants</strong><br>";
    echo "NOUVEAUX épisodes détectés: <strong style='color:green'>$nouveaux</strong><br>";

    if ($nouveaux > 0) {
        echo "<br><h3 style='color:green'>✨ NOUVEAUX ÉPISODES TROUVÉS:</h3>";
        foreach ($nouveaux_liste as $i => $ep) {
            echo ($i+1) . ". <strong>" . htmlspecialchars($ep['title']) . "</strong><br>";
            echo "   <small>" . htmlspecialchars($ep['url']) . "</small><br><br>";
        }

        echo "<br><h3>🎯 CONCLUSION</h3>";
        echo "<p style='background:#d4edda;padding:10px;border:1px solid #c3e6cb;'>
        Il y a $nouveaux nouveaux épisodes à ajouter !<br>
        Si tu lances save_podcast_in_json_file($post_id), ils seront ajoutés.
        </p>";

    } else {
        echo "<br><h3>🎯 CONCLUSION</h3>";
        echo "<p style='background:#fff3cd;padding:10px;border:1px solid #ffc107;'>
        TOUS les épisodes du feed RSS sont DÉJÀ dans ton fichier JSON.<br>
        C'est normal ! Le feed RSS ne contient que les derniers épisodes (souvent 100-300).<br>
        Même si PodcastIndex dit qu'il y a plus d'épisodes, ils ne sont pas tous dans le feed RSS.
        </p>";

        echo "<h4>Vérification:</h4>";
        echo "1. Va sur <a href='$feed_url' target='_blank'>le feed RSS</a><br>";
        echo "2. Compte manuellement combien il y a d'épisodes<br>";
        echo "3. Compare avec les " . count($existing_urls) . " épisodes dans ton JSON<br>";
    }

    die();
}

/*
function replace_podcast_episodes_for_post($post_id) {
    $fileName = get_stylesheet_directory() . "/db/podcast.json";

    echo "<h1>REMPLACEMENT DES ÉPISODES POUR LE POST $post_id</h1><hr>";

    // 1. Charger le JSON
    if (!file_exists($fileName)) {
        echo "<span style='color:red'>❌ Fichier JSON n'existe pas</span>";
        die();
    }

    $all_episodes = json_decode(file_get_contents($fileName), true) ?: [];
    echo "📂 Total épisodes avant: <strong>" . count($all_episodes) . "</strong><br>";

    // 2. Compter les épisodes de ce post
    $old_count = 0;
    foreach ($all_episodes as $ep) {
        if ($ep['post_id'] == $post_id) {
            $old_count++;
        }
    }
    echo "📊 Épisodes du post $post_id avant: <strong>$old_count</strong><br><br>";

    // 3. SUPPRIMER les anciens épisodes de ce post
    $all_episodes = array_filter($all_episodes, function($ep) use ($post_id) {
        return $ep['post_id'] != $post_id;
    });

    echo "🗑️ Anciens épisodes supprimés<br>";
    echo "📂 Total épisodes après suppression: <strong>" . count($all_episodes) . "</strong><br><br>";

    // 4. Sauvegarder temporairement
    $newJsonContent = json_encode(array_values($all_episodes), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    file_put_contents($fileName, $newJsonContent);

    echo "✅ JSON sauvegardé sans les anciens épisodes<br><br>";

    // 5. Lancer save_podcast_in_json_file pour ajouter les nouveaux
    echo "<h2>Ajout des nouveaux épisodes...</h2>";

    $result = save_podcast_in_json_file($post_id);

    if ($result['status'] === 'success') {
        echo "<p style='background:#d4edda;padding:10px;border:1px solid #c3e6cb;'>";
        echo "✅ <strong>SUCCÈS !</strong><br>";
        echo "Nouveaux épisodes ajoutés: <strong>" . $result['new_episodes'] . "</strong><br>";
        echo "</p>";

        // Vérifier le résultat final
        $all_episodes = json_decode(file_get_contents($fileName), true) ?: [];
        $new_count = 0;
        foreach ($all_episodes as $ep) {
            if ($ep['post_id'] == $post_id) {
                $new_count++;
            }
        }

        echo "<h2>📊 Résultat final:</h2>";
        echo "Avant: $old_count épisodes (anciennes URLs)<br>";
        echo "Après: <strong style='color:green'>$new_count épisodes (nouvelles URLs)</strong><br>";

    } else {
        echo "<p style='background:#f8d7da;padding:10px;border:1px solid #f5c6cb;'>";
        echo "❌ Erreur: " . $result['message'];
        echo "</p>";
    }

    die();
}
*/
function replace_podcast_episodes_for_post($request) {

    $post_id = $request->get_param('post_id');
    if (!$post_id) {
        return new WP_REST_Response(['error' => 'post_id requis'], 400);
    }

    $logFile = get_stylesheet_directory() . "/db/replace_log.txt";
    $log = function($msg) use ($logFile) {
        file_put_contents($logFile, date('H:i:s') . " - $msg\n", FILE_APPEND);
    };

    $log("=== DEBUT post $post_id ===");

    @ini_set('max_execution_time', 0);
    @ini_set('memory_limit', '1024M');
    set_time_limit(0);

    $fileName = get_stylesheet_directory() . "/db/podcast.json";
    $log("Fichier: $fileName");

    if (!file_exists($fileName)) {
        $log("ERREUR: Fichier manquant");
        return new WP_REST_Response(['error' => 'Fichier manquant'], 500);
    }

    $log("Lecture JSON...");
    $all_episodes = json_decode(file_get_contents($fileName), true);

    if (!$all_episodes) {
        $log("ERREUR: JSON invalide");
        return new WP_REST_Response(['error' => 'JSON invalide'], 500);
    }

    $log("Total episodes: " . count($all_episodes));

    $old_count = 0;
    foreach ($all_episodes as $ep) {
        if ($ep['post_id'] == $post_id) $old_count++;
    }
    $log("Anciens: $old_count");

    $log("Suppression...");
    $all_episodes = array_values(array_filter($all_episodes, function($ep) use ($post_id) {
        return $ep['post_id'] != $post_id;
    }));
    $log("Apres suppression: " . count($all_episodes));

    $feedid = get_field('origin_id', $post_id);
    if (!$feedid) {
        $log("ERREUR: origin_id manquant");
        return new WP_REST_Response(['error' => 'origin_id manquant'], 500);
    }
    $log("Feed ID: $feedid");

    $apiKey = 'UQ9BK94AUNCCNCVVFRTZ';
    $apiSecret = 'teMYqdrBgamSWpVnd7q4WABSBBZz3j$^uVSWwHuH';
    $time = time();
    $hash = sha1($apiKey . $apiSecret . $time);

    $headers = [
        "User-Agent: LivelearPodcast",
        "X-Auth-Key: $apiKey",
        "X-Auth-Date: $time",
        "Authorization: $hash"
    ];

    $log("API call...");
    $url = 'https://api.podcastindex.org/api/1.0/podcasts/byfeedid?id=' . $feedid;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $log("ERREUR cURL: " . curl_error($ch));
        curl_close($ch);
        return new WP_REST_Response(['error' => 'cURL error'], 500);
    }
    curl_close($ch);

    $data = json_decode($response, true);
    if (!isset($data['feed']['url'])) {
        $log("ERREUR: Pas d'URL");
        return new WP_REST_Response(['error' => 'Pas d\'URL'], 500);
    }

    $feed_url = $data['feed']['url'];
    $log("Feed URL OK");

    $log("Chargement XML...");
    libxml_use_internal_errors(true);

    $context = stream_context_create([
        'http' => ['timeout' => 30, 'user_agent' => 'LivelearPodcast']
    ]);

    $xml_content = @file_get_contents($feed_url, false, $context);
    if (!$xml_content) {
        $log("ERREUR: Chargement XML failed");
        return new WP_REST_Response(['error' => 'XML error'], 500);
    }

    $xml = simplexml_load_string($xml_content);
    if (!$xml) {
        $log("ERREUR: Parse XML failed");
        return new WP_REST_Response(['error' => 'Parse error'], 500);
    }

    $items = $xml->channel[0]->item;
    $total = count($items);
    $log("Items: $total");

    $log("Traitement...");
    $url_image = get_field('url_image_xml', $post_id);
    $new_count = 0;

    foreach ($items as $pod) {
        if (!isset($pod->enclosure) || !$pod->enclosure->attributes()) continue;

        $mp3 = (string)$pod->enclosure->attributes()->url;
        if (!$mp3) continue;

        $all_episodes[] = [
            'post_id' => intval($post_id),
            'episode_id' => $mp3,
            'episode_image' => ((string)$pod->children('itunes', true)->image->attributes()->href) ?: $url_image,
            'episode_title' => (string)$pod->title,
            'episode_description' => substr((string)$pod->description, 0, 180),
            'episode_date' => (string)$pod->pubDate ?: date('Y-m-d H:i:s'),
        ];

        $new_count++;
        if ($new_count % 50 == 0) $log("Traite: $new_count");
    }

    $log("Total traite: $new_count");

    $log("Sauvegarde...");

    // Nettoyer les données avant encodage
    foreach ($all_episodes as &$ep) {
        $ep['episode_title'] = mb_convert_encoding($ep['episode_title'], 'UTF-8', 'UTF-8');
        $ep['episode_description'] = mb_convert_encoding($ep['episode_description'], 'UTF-8', 'UTF-8');
        $ep['episode_image'] = mb_convert_encoding($ep['episode_image'], 'UTF-8', 'UTF-8');
        $ep['episode_id'] = mb_convert_encoding($ep['episode_id'], 'UTF-8', 'UTF-8');

        $ep['episode_title'] = preg_replace('/[\x00-\x1F\x7F]/u', '', $ep['episode_title']);
        $ep['episode_description'] = preg_replace('/[\x00-\x1F\x7F]/u', '', $ep['episode_description']);
    }
    unset($ep);

    $log("Donnees nettoyees");

    $json = json_encode(
        $all_episodes,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_IGNORE
    );

    if (!$json) {
        $error = json_last_error_msg();
        $log("ERREUR Encodage: $error");

        $json = json_encode($all_episodes, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_IGNORE);

        if (!$json) {
            $log("ERREUR Encodage meme sans PRETTY_PRINT");
            return new WP_REST_Response(['error' => 'Encodage: ' . $error], 500);
        }

        $log("Encode SANS pretty print");
    }

    $log("JSON encode OK, taille: " . strlen($json) . " bytes");

    if (file_put_contents($fileName, $json) === false) {
        $log("ERREUR: Ecriture fichier");
        return new WP_REST_Response(['error' => 'Ecriture'], 500);
    }

    $log("Sauvegarde OK");

    $all_episodes = json_decode(file_get_contents($fileName), true);
    $final = 0;
    foreach ($all_episodes as $ep) {
        if ($ep['post_id'] == $post_id) $final++;
    }

    $log("SUCCES: Avant=$old_count Apres=$final");
    $log("=== FIN ===\n");

    return new WP_REST_Response([
        'success' => true,
        'before' => $old_count,
        'after' => $final,
        'added' => $new_count
    ]);
}

