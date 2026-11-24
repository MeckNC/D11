<?php

/**
 * @param int $task_id
 *
 * @return array The deserialized JSON response from Acquia API.
 */
function get_task_status($env, $task_id) {
  // Make the request to get the task status.
  // Note: only v1 supports tasks.
  $resource_uri = "api/v1/wip/task/{$task_id}/status";
  $url = $env . '/' . $resource_uri;
  $username = $_SERVER['ACSF_API_USERNAME'];
  $password = $_SERVER['ACSF_API_KEY'];
  $context = stream_context_create([
    'ssl' => [
      'verify_peer' => false,
      'verify_peer_name' => false,
    ],
    'http' => [
      'method' => 'GET',
      'header'  => "Authorization: Basic " . base64_encode("$username:$password")
    ]
  ]);

  $json = file_get_contents($url, false, $context);
  return json_decode($json, TRUE);
}

/**
 * @return array The deserialized JSON response from Acquia API.
 */
function get_git_refs($env) {
  $resource_uri = "api/v1/vcs?type=sites";
  $url = $env . '/' . $resource_uri;
  $username = $_SERVER['ACSF_API_USERNAME'];
  $password = $_SERVER['ACSF_API_KEY'];
  $context = stream_context_create([
    'ssl' => [
      'verify_peer' => false,
      'verify_peer_name' => false,
    ],
    'http' => [
      'method' => 'GET',
      'header'  => "Authorization: Basic " . base64_encode("$username:$password") . "\r\nContent-Type: application/x-www-form-urlencoded\r\n",
    ]
  ]);

  $json = file_get_contents($url, false, $context);
  return json_decode($json, TRUE);
}

/**
 * Initiate a code switch on the provided environment.
 *
 * @param string $env
 *   The environment api endpoint to use
 * @param string $ref
 *   The git ref to deploy.
 *
 * @return array The deserialized JSON response from Acquia API.
 */
function deploy_code($env, $ref) {
  $resource_uri = "api/v1/update";
  $url = $env . '/' . $resource_uri;
  $username = $_SERVER['ACSF_API_USERNAME'];
  $password = $_SERVER['ACSF_API_KEY'];

  $postdata = http_build_query([
    'sites_ref' => $ref,
    'sites_type' => 'code'
  ]);
  $context = stream_context_create([
    'ssl' => [
      'verify_peer' => false,
      'verify_peer_name' => false,
    ],
    'http' => [
      'method' => 'POST',
      'header'  => "Authorization: Basic " . base64_encode("$username:$password") . "\r\nContent-Type: application/x-www-form-urlencoded\r\n",
      'content' => $postdata,
    ]
  ]);

  $json = file_get_contents($url, false, $context);
  return json_decode($json, TRUE);
}

/**
 * Check that the provided git ref exists on the provided environment.
 *
 * @param string $env
 *   The environment api endpoint to use
 * @param string $ref
 *   The git ref to deploy.
 */
function check_ref_exists($env, $ref) {
  try {
    echo "Checking if $ref exists on $env\n";

    $response = get_git_refs($env, $ref);
    if (empty($response['available'])) {
      // Print debug info.
      print_r($response);

      throw new \Exception('Invalid API response.');
    }

    $found = FALSE;
    foreach ($response['available'] as $gitref) {
      if ($gitref == $ref) {
        $found = TRUE;
        break;
      }
    }

    if (!$found) {
      throw new \Exception("The provided reference $ref does not exist on $env");
    }

    echo "Ref $ref exists.\n";
  } catch (\Exception $e) {
    echo "Failed to checkout code, reason: \n\t{$e->getMessage()}\n\n";
    exit(1);
  }
}

function get_sites($env) {
  $resource_uri = "api/v1/sites?limit=1000";
  $url = $env . '/' . $resource_uri;
  $username = $_SERVER['ACSF_API_USERNAME'];
  $password = $_SERVER['ACSF_API_KEY'];

  $context = stream_context_create([
    'ssl' => [
      'verify_peer' => FALSE,
      'verify_peer_name' => FALSE,
    ],
    'http' => [
      'method' => 'GET',
      'header' => "Authorization: Basic " . base64_encode("$username:$password") . "\r\nContent-Type: application/x-www-form-urlencoded\r\n",
    ]
  ]);

  $json = file_get_contents($url, FALSE, $context);
  $json = json_decode($json, TRUE);
  return $json['sites'];
}

/**
 * Start a backup for the given site and environment.
 *
 * @param string $env
 *   The environment api endpoint to use
 * @param array $site
 *   The site too backup.
 *
 * @return mixed
 */
function start_backup($env, $site) {
  $resource_uri = "api/v1/sites/{$site['id']}/backup";
  $url = $env . '/' . $resource_uri;
  $username = $_SERVER['ACSF_API_USERNAME'];
  $password = $_SERVER['ACSF_API_KEY'];

  $postdata = http_build_query([
    'components' => ['database', 'public files', 'private files'],
  ]);

  $context = stream_context_create([
    'ssl' => [
      'verify_peer' => false,
      'verify_peer_name' => false,
    ],
    'http' => [
      'method' => 'POST',
      'header'  => "Authorization: Basic " . base64_encode("$username:$password") . "\r\nContent-Type: application/x-www-form-urlencoded\r\n",
      'content' => $postdata,
    ]
  ]);

  $json = file_get_contents($url, false, $context);
  return json_decode($json, TRUE);
}

/**
 * Start a backup for every site on a given environment.
 *
 * @param string $env
 *   The environment api endpoint to use
 *
 * @return mixed
 */
function backup($env) {
  $sites = get_sites($env);
  try {
    $return_code = 0;

    $tasks = [];
    echo "Backing up all sites on $env\n";

    foreach ($sites as $site) {
      $response = start_backup($env, $site);
      if (!isset($response['task_id']) || empty($response['task_id'])) {
        $name = $site['site'];
        trigger_error("Unable to start backup process for $name, response was: " . print_r($response, 1), E_USER_WARNING);
      }
      else {
        $tasks[] = $response;
      }
    }

    // This task may take up to 30 mins, so we do 60 iterations at 30 second
    // intervals, which gives us about 33 mins of wait time.
    $iteration = 0;
    while ($iteration < 60) {
      foreach ($tasks as $t => $task) {
        $task_status = get_task_status($env, $task['task_id']);

        // Debug info.
        print_r($task_status);

        // If complete, print a message.
        if (!empty($task_status['wip_task']['completed'])) {
          echo "Task {$task['task_id']} is completed at {$task_status['wip_task']['completed']}.\n";
          unset ($tasks[$t]);
        }
      }
      $iteration++;

      if (empty($tasks)) {
        break;
      }

      sleep(30);
    }

    if ($iteration >= 60) {
      throw new \Exception("Waited too long for task to complete. Completed {$iteration} iterations with 30 seconds sleep between iterations.");
    }

    // Task completed, but maybe errors.
    exit($return_code);
  } catch (\Exception $e) {
    echo "Failed to start backups, reason: \n\t{$e->getMessage()}\n\n";
    exit(1);
  }
}

/**
 * Checkout the git ref on the provided environment and monitor progress.
 *
 * @param string $env
 *   The environment api endpoint to use
 * @param string $ref
 *   The git ref to deploy.
 */
function checkout_code($env, $ref) {
  try {
    $return_code = 0;

    echo "Deploying {$ref} to $env\n";

    $response = deploy_code($env, $ref);
    if (!isset($response['task_id']) || empty($response['task_id'])) {
      throw new \Exception('Unable to deploy, response was: ' . print_r($response, 1));
    }
    $task_id = $response['task_id'];

    // This task may take up to 30 mins, so we do 200 iterations at 10 second
    // intervals, which gives us about 33 mins of wait time.
    $iteration = 0;
    $start_time = time();
    while ($iteration < 200) {
      $task_status = get_task_status($env, $task_id);

      // Debug info.
      print_r($task_status);

      // If complete, print a message.
      if (!empty($task_status['wip_task']['completed'])) {
        echo "Task {$task_id} is completed at {$task_status['wip_task']['completed']}.\n";
        break;
      }
      $iteration++;
      sleep(10);
    }

    if ($iteration >= 200) {
      throw new \Exception("Waited too long for task to complete. Completed {$iteration} iterations with 10 seconds sleep between iterations.");
    }

    // If the status is not 16 it failed, and therefore we should fail the script.
    if (16 != $task_status['wip_task']['status']) {
      throw new \Exception("Task {$task_status['wip_task']['id']} failed with status code {$task_status['wip_task']['status']}.\n");
    }

    // Task completed, but maybe errors.
    exit($return_code);
  } catch (\Exception $e) {
    echo "Failed to checkout code, reason: \n\t{$e->getMessage()}\n\n";
    exit(1);
  }
}

function start_env_stage($env, $sites, $wipe_target_environment = TRUE, $synchronize_all_users = TRUE) {
  $resource_uri = "api/v2/stage";
  $url = 'https://www.mecklenburgacsf.acsitefactory.com' . '/' . $resource_uri;
  $username = $_SERVER['ACSF_API_USERNAME'];
  $password = $_SERVER['ACSF_API_KEY'];

  $acsf_sites = get_sites('https://www.mecklenburgacsf.acsitefactory.com');

  $sites = explode(',', $sites);

  $site_ids = [];
  foreach ($acsf_sites as $site) {
    if (in_array($site['site'], $sites)) {
      $site_ids[] = $site['id'];
    }
  }

  if (!$site_ids) {
    throw new \Exception("List of sites to deploy is empty.");
  }

  $postdata = json_encode([
    'to_env' => $env,
    'sites' => $site_ids,
    'wipe_target_environment'=> TRUE,
    'synchronize_all_users' => TRUE,
  ]);

  $context = stream_context_create([
    'ssl' => [
      'verify_peer' => FALSE,
      'verify_peer_name' => FALSE,
    ],
    'http' => [
      'method' => 'POST',
      'header' => "Authorization: Basic " . base64_encode("$username:$password") . "\r\nContent-Type: application/json\r\n",
      'content' => $postdata,
    ]
  ]);

  $json = file_get_contents($url, false, $context);
  return json_decode($json, TRUE);
}

function stage_lower_environment($env, $sites) {
  try {
    $return_code = 0;

    echo "Staging prod content to $env sites $sites\n";

    $response = start_env_stage($env, $sites);
    if (!isset($response['task_id']) || empty($response['task_id'])) {
      throw new \Exception('Unable to stage content, response was: ' . print_r($response, 1));
    }
    $task_id = $response['task_id'];

    // This task may take up to 30 mins, so we do 200 iterations at 10 second
    // intervals, which gives us about 33 mins of wait time.
    $iteration = 0;
    $start_time = time();
    while ($iteration < 200) {
      $task_status = get_task_status('https://www.mecklenburgacsf.acsitefactory.com', $task_id);

      // Debug info.
      print_r($task_status);

      // If complete, print a message.
      if (!empty($task_status['wip_task']['completed'])) {
        echo "Task {$task_id} is completed at {$task_status['wip_task']['completed']}.\n";
        break;
      }
      $iteration++;
      sleep(30);
    }

    if ($iteration >= 120) {
      throw new \Exception("Waited too long for task to complete. Completed {$iteration} iterations with 30 seconds sleep between iterations.");
    }

    // If the status is not 16 it failed, and therefore we should fail the script.
    if (16 != $task_status['wip_task']['status']) {
      throw new \Exception("Task {$task_status['wip_task']['id']} failed with status code {$task_status['wip_task']['status']}.\n");
    }

    // Task completed, but maybe errors.
    exit($return_code);
  } catch (\Exception $e) {
    echo "Failed to checkout code, reason: \n\t{$e->getMessage()}\n\n";
    exit(1);
  }
}
