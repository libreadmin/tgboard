<?php
/**
 * Created by PhpStorm.
 * Date: 2024/12/13 17:35
 */

namespace App\Process;

use Illuminate\Support\Facades\Storage;
use Supervisor\Exception\Fault\BadNameException;
use Supervisor\Supervisor;
use Symfony\Component\Process\PhpExecutableFinder;

class SupervisorProcess
{

    /**
     * @var Supervisor
     */
    protected $supervisor;

    /**
     * @var string
     */
    protected $process_name;

    public function __construct($process_name) {
        $this->process_name = $process_name;
        // Create Guzzle HTTP client
        $guzzleClient = new \GuzzleHttp\Client([
            'auth' => [env('SUPERVISOR_HTTP_USER'), env('SUPERVISOR_HTTP_PASSWORD')],
        ]);

        // Pass the url and the guzzle client to the fXmlRpc Client
        $client = new \fXmlRpc\Client(
            env('SUPERVISOR_HTTP_URI'),
            new \fXmlRpc\Transport\PsrTransport(
                new \GuzzleHttp\Psr7\HttpFactory(),
                $guzzleClient
            )
        );

        $this->supervisor = new Supervisor($client);
    }

    /**
     * @param $command
     * @param $directory
     * @param $user
     * @return string
     */
    public function create($command, $directory, $user) {
        $stub = file_get_contents(base_path('resources/stubs/supervisor.stub'));
        $replacements = [
            '{{process_name}}' => $this->process_name,
            '{{command}}' => $command,
            '{{directory}}' => $directory,
            '{{user}}' => $user,
        ];
        foreach ($replacements as $placeholder => $value) {
            $stub = str_replace($placeholder, $value, $stub);
        }
        Storage::makeDirectory("supervisor.d");
        Storage::put("supervisor.d/{$this->process_name}.conf", $stub);

        [$added, $changed, $removed] = $this->reloadConfig()[0];
        if (in_array($this->process_name, $added)) {
            $this->addProcessGroup();
        }

        return Storage::path("supervisor.d/{$this->process_name}.conf");
    }

    /**
     * @return bool
     */
    public function remove() {
        if($this->isRunning()) {
            $this->stopProcess();
        }
        Storage::delete("supervisor.d/{$this->process_name}.conf");
        $this->reloadConfig();
        return $this->removeProcessGroup();
    }

    /**
     * @param $command
     * @return string
     */
    public function createArtisanCommand($command) {
        $phpBinaryFinder = new PhpExecutableFinder();
        $phpBinaryPath = $phpBinaryFinder->find();
        $artisan = base_path('artisan');
        $work_dir = base_path();
        $user_info = \posix_getpwuid(\posix_getuid());
        $user=$user_info['name'];

        $full_command = "$phpBinaryPath $artisan $command";
        return $this->create($full_command, $work_dir, $user);
    }

    /**
     * @return bool
     */
    public function isExist() {
        return Storage::fileExists("supervisor.d/{$this->process_name}.conf");
    }

    /**
     * @return array
     */
    public function getProcessInfo() {
        return $this->supervisor->getProcessInfo($this->process_name);
    }

    /**
     * @return bool
     */
    public function stopProcess() {
        return $this->supervisor->stopProcess($this->process_name);
    }

    /**
     * @return bool
     */
    public function startProcess() {
        return $this->supervisor->startProcess($this->process_name, false);
    }

    /**
     * @return bool
     */
    public function isRunning() {
        try {
            $process = $this->supervisor->getProcess($this->process_name);
        } catch (BadNameException $e) {
            return  false;
        }
        return $process->isRunning();
    }

    /**
     * @return array
     */
    public function reloadConfig() {
        return $this->supervisor->reloadConfig();
    }

    /**
     * @return bool
     */
    public function addProcessGroup() {
        return $this->supervisor->addProcessGroup($this->process_name);
    }

    /**
     * @return bool
     */
    public function removeProcessGroup() {
        return $this->supervisor->removeProcessGroup($this->process_name);
    }
}
