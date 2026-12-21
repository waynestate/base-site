<?php

use Symfony\Component\Process\Process;

/**
 * Pull in environment
 */
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

/**
 * Application name
 */
$appname = env('APP_NAME');

/**
 * Remote server connection string
 */
$server_map = [
    'dev' => '', // dev.domain.com
    'production' => '', // domain.com
];
/**
 * Repository source
 */
$source_repo = ''; // git@github.com:username/repo.git
/**
 * Deployment base path
 */
$deploy_basepath = ''; // /var/www/html/
/**
 * Remote server service user(group) that the application runs as
 */
$serviceowner = 'apache';
/**
 * shared sub-directories name , eg: storage
 */
$shared_subdirs = [
    'storage',
];
/**
 * Exclude patterns for the release tar archive
 */
$exclude_patterns = [
    'node_modules',
    'storage',
    'tests',
    '.env',
    '.env.example',
    '*.map',
    'composer.lock',
    'package-lock.json',
    'resources/js',
    'resources/scss',
    'resources/images',
    'Envoy.blade.php',
    'phpunit.xml',
    '.phpunit.cache',
    'phpstan.neon',
    'pint.json',
    'eslint.config.js',
    '.stylelintrc',
    '.editorconfig',
    'sami.php',
    'fontello-config.json',
    '.github',
    'hooks',
    'stubs',
    'makefile',
    'server.php',
    'tailwind.config.js',
    'vite.config.mjs',
    'postcss.config.js',
    'scripts',
    'README.md',
    'CONTRIBUTING.md',
    'CODEOWNERS',
    'AGENTS.md',
];

function getReleaseHash() {
    $process = new Process(['git', 'rev-parse', 'HEAD']);
    $process->run();

    return trim($process->getOutput());
}

function isReleaseCurrent($dir, $hash) {
    return file_exists($dir . '/release_' . $hash . '.tgz');
}
?>

@setup
if ( ! isset($appname) ) { throw new Exception('App Name is not set'); }
if ( ! isset($server_map['dev']) && $server_map['dev'] != '' ) { throw new Exception('SSH development login username/host is not set'); }
if ( ! isset($server_map['production']) && $server_map['production'] != '' ) { throw new Exception('SSH production login username/host is not set'); }
if ( ! isset($source_repo) ) { throw new Exception('Git repository is not set'); }
if ( ! isset($serviceowner) ) { throw new Exception('Service Owner is not set'); }
if ( ! isset($deploy_basepath) ) { throw new Exception('Path is not set'); }
if ( substr($deploy_basepath, 0, 1) !== '/' ) { throw new Exception('Careful - your path does not begin with /'); }

$envoy_servers = array_merge(['local'=>'localhost',],$server_map);

$now = new DateTime();
$dateDisplay = $now->format('Y-m-d H:i:s');
$date = $now->format('YmdHis');

$remote_server = (isset($on) && $on == 'production') ? 'production' : 'dev';
if(!isset($branch)){
    $branch = (isset($remote_server) && $remote_server == 'production' ? "master" : "develop");
}else{
    $remote_server = 'dev';
}

$source_name = 'source';

$app_base = $deploy_basepath.$appname;
$source_dir = $app_base.'/'.$source_name;
$release_dir = $app_base.'/releases';
$app_dir = $app_base.'/current';
$prev_dir = $app_base.'/prevrelease';
$last_dir = $app_base.'/lastrelease';
$shared_dir = $app_base.'/shared';
$release = 'release_' . $date;
$tmp_dir = $app_base.'/tmp';

$local_dir = getcwd();
$localdeploy_dirname = '.envoydeploy';
$localdeploy_base = $local_dir.'/'.$localdeploy_dirname;
$localdeploy_source_dir = $localdeploy_base.'/'.$source_name;
$localdeploy_tmp_dir = $localdeploy_base.'/tmp';

$release_hash = getReleaseHash();
$release_current = isReleaseCurrent($localdeploy_tmp_dir, $release_hash);

$exclude_flags = implode(' ', array_map(function ($pattern) use ($source_name) {
    $target = str_starts_with($pattern, '*') ? $pattern : $source_name . '/' . ltrim($pattern, '/');

    return '--exclude=' . escapeshellarg($target);
}, $exclude_patterns));
@endsetup

@servers($envoy_servers)

@macro('deploy')
show_env_local
show_env_remote
init_basedir_local
init_basedir_remote
updaterepo_localsrc
depsinstall_localsrc
packrelease_localsrc
rcpreleasepack_to_remote
extractreleasepack_on_remote
syncshareddata_remotesrc
baseenvlink_remoterelease
prepare_remoterelease
migrate_remote_release
link_newrelease_on_remote
cache_remote_release
cleanup_oldreleases_on_remote
clean_localsrc
@endmacro

@macro('rollback')
link_rollback_on_remote
@endmacro

@task('show_env_local', ['on' => 'local'])
echo '----';
echo 'Current Release Name: {{$release}}';
echo 'Current branch is {{$branch}}';
echo 'Deployment Start at {{$dateDisplay}}';
echo 'App base {{ $localdeploy_base }}';
echo 'Deploy hash {{ $release_hash }}';
echo 'Is this a redeploy? {{ ($release_current)?'Yes':'No' }}';
echo '----';
@endtask

@task('show_env_remote', ['on' => $remote_server])
echo '----';
echo 'Current Release Name: {{$release}}';
echo 'Current branch is {{$branch}}';
echo 'Deployment Start at {{$dateDisplay}}';
echo 'Releases dir {{ $release_dir }}';
echo 'Shared dir {{ $shared_dir }}';
echo 'App base {{ $app_base }}';
echo '----';
@endtask

@task('init_basedir_local', ['on' => 'local'])
[ -d {{ $localdeploy_base }} ] || mkdir -p {{ $localdeploy_base }};
[ -d {{ $localdeploy_source_dir }} ] || mkdir -p {{ $localdeploy_source_dir }};
[ -d {{ $localdeploy_tmp_dir }} ] || mkdir -p {{ $localdeploy_tmp_dir }};
@endtask

@task('init_basedir_remote', ['on' => $remote_server])

if [ ! -d {{ $release_dir }} ]; then
    mkdir -p -m 02770 {{ $release_dir }};
    chgrp marketing {{ $release_dir }};
    chmod g+s {{ $release_dir }};
fi

if [ ! -d {{ $shared_dir }}/storage ]; then
    mkdir -p -m 02770 {{ $shared_dir }}/storage;
    chgrp marketing {{ $shared_dir }}/storage;
    chmod g+s {{ $shared_dir }}/storage;
fi

[ -d {{ $shared_dir }}/storage/debugbar ] || mkdir -p -m 02770 {{ $shared_dir }}/storage/debugbar;
[ -d {{ $shared_dir }}/storage/logs ] || mkdir -p -m 02770 {{ $shared_dir }}/storage/logs;
[ -d {{ $shared_dir }}/storage/app ] || mkdir -p -m 02770 {{ $shared_dir }}/storage/app;
[ -d {{ $shared_dir }}/storage/app/public ] || mkdir -p -m 02770 {{ $shared_dir }}/storage/app/public;
[ -d {{ $shared_dir }}/storage/framework ] || mkdir -p -m 02770 {{ $shared_dir }}/storage/framework;
[ -d {{ $shared_dir }}/storage/framework/cache ] || mkdir -p -m 02770 {{ $shared_dir }}/storage/framework/cache;
[ -d {{ $shared_dir }}/storage/framework/views ] || mkdir -p -m 02770 {{ $shared_dir }}/storage/framework/views;

[ -d {{ $app_base }}/tmp ] || mkdir -p 02770 {{ $app_base }}/tmp;
@endtask

@task('updaterepo_localsrc', ['on' => 'local'])
    set -e;
    echo "LocalSource Repository update...";
    if [ ! {{ $release_current }} ]; then
        if [ -d {{ $localdeploy_source_dir }}/.git ]; then
            echo "Repository exists only update...";
            echo "Cleaning up old _resources"
            [ -d {{ $localdeploy_source_dir }}/public/_resources ] && rm -rf {{ $localdeploy_source_dir }}/public/_resources
            cd {{ $localdeploy_source_dir }};
            git fetch origin;
            echo "Discarding any local changes left over from a previous build...";
            git reset --hard HEAD;
            git clean -fd;
            git checkout -B {{ $branch }} origin/{{ $branch }};
            git pull origin {{ $branch }};
        else
            echo "No Previous Repository exits and cloning...";
            git clone {{ $source_repo }} --branch={{ $branch }} --depth=1 {{ $localdeploy_source_dir }};
        fi
        echo "LocalSource Repository updated.";
    fi
@endtask

@task('depsinstall_localsrc', ['on' => 'local'])
    set -e;
    if [ ! {{ $release_current }} ]; then
        echo "LocalSource Dependencies install...";
        cd {{ $localdeploy_source_dir }};

        echo "Composer install...";
        make composerinstallproduction
        echo "Composer installed.";

        echo "Generate the artisan key...";
        make generatekey

        echo "npm install...";
        make npm;
        echo "npm installed.";

        echo "Compile assets...";
        make buildproduction;
        echo "Assets compiled.";

        echo "LocalSource Dependencies installed.";
    fi
@endtask

@task('packrelease_localsrc', ['on' => 'local'])
    set -e;
    if [ ! {{ $release_current }} ]; then
        echo "LocalSource Pack release...";
        [ -f {{ $localdeploy_tmp_dir }}/release_{{ $release_hash }}.tgz ] && rm -rf {{ $localdeploy_tmp_dir }}/release_{{ $release_hash }}.tgz;
        cd {{ $localdeploy_base }}/;
        COPYFILE_DISABLE=1 tar --exclude-vcs {{ $exclude_flags }} --no-xattrs -czf {{ $localdeploy_tmp_dir }}/release_{{ $release_hash }}.tgz {{ $source_name }};
        echo "LocalSource Pack release Done.";
    fi
@endtask

@task('rcpreleasepack_to_remote', ['on' => 'local'])
    echo "rcp localpack release to remote...";
    if [ -f {{ $localdeploy_tmp_dir }}/release_{{ $release_hash }}.tgz ]; then
        rsync -avz --info=progress2 --port 22 {{ $localdeploy_tmp_dir }}/release_{{ $release_hash }}.tgz {{ $server_map[$remote_server] }}:{{ $tmp_dir }}/;
    else
        echo "localpack release NOT EXISTS.";
    exit 1;
    fi
    echo "rcp localpack release to remote Done.";
@endtask

@task('clean_localsrc', ['on' => 'local'])
    echo "cleaning previous local release files...";
    find {{ $localdeploy_tmp_dir }} -type f -name "*.tgz" ! -name "release_{{ $release_hash }}.tgz" -exec rm -f {} \;
    echo "previous local release files cleaned"
@endtask

@task('extractreleasepack_on_remote', ['on' => $remote_server])
    echo "extract pack release on remote...";
    if [ -f {{ $tmp_dir }}/release_{{ $release_hash }}.tgz ]; then
        [ -d {{ $tmp_dir }}/{{ $source_name }} ] && rm -rf {{ $tmp_dir }}/{{ $source_name }};
        tar zxf {{ $tmp_dir }}/release_{{ $release_hash }}.tgz -C {{ $tmp_dir }} --warning=no-timestamp;
        if [ -d {{ $tmp_dir }}/{{ $source_name }} ]; then
            if [ -d {{ $source_dir }} ]; then
                echo "Previous Remote Source Dir Exists,Moving.";
                [ -d {{ $app_base }}/source_prev ] && rm -rf {{ $app_base }}/source_prev;
                mv {{ $source_dir }} {{ $app_base }}/source_prev;
                mv {{ $tmp_dir }}/{{ $source_name }} {{ $source_dir }};
            else
                mv {{ $tmp_dir }}/{{ $source_name }} {{ $source_dir }};
            fi
        else
            echo "extract pack release on remote ERROR.";
            exit 1;
        fi
        else
            echo "pack release NOT EXISTS.";
            exit 1;
    fi
    echo "extract pack release on remote Done.";
@endtask

@task('syncshareddata_remotesrc', ['on' => $remote_server])
echo "RemoteSource Sync SharedData...";
ln -fs {{ $shared_dir }}/storage {{ $source_dir }}/storage
ln -fs {{ $shared_dir }}/storage/app/public {{ $source_dir }}/public/_static
echo "RemoteSource Sync SharedData Done.";
@endtask

@task('baseenvlink_remoterelease', ['on' => $remote_server])
echo "RemoteRelease Environment file setup...";
if [ -f {{ $app_base }}/.env ]; then
[ -f {{ $source_dir }}/.env ] && rm -rf {{ $source_dir }}/.env;
ln -nfs {{ $app_base }}/.env {{ $source_dir }}/.env && chgrp -h {{$serviceowner}} {{ $source_dir }}/.env;
fi
echo "RemoteRelease Environment file setup Done.";
@endtask

@task('prepare_remoterelease', ['on' => $remote_server])
    echo "RemoteRelease Prepare...";
    mv {{ $source_dir }} {{ $release_dir }}/{{ $release }}
    chmod -R g+s {{ $release_dir }}/{{ $release }}
    chmod -R 02770 {{ $release_dir }}/{{ $release }}/bootstrap/cache
    echo "RemoteRelease Prepare Done.";
@endtask

@task('migrate_remote_release', ['on' => $remote_server])
shopt -s expand_aliases
source ~/.bashrc
if [ -f {{ $app_base }}/.env ]; then
    DB_CONN=$(grep -E '^DB_CONNECTION=' {{ $app_base }}/.env | tail -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'")
    DB_PATH=$(grep -E '^DB_DATABASE=' {{ $app_base }}/.env | tail -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'")

    if [ "$DB_CONN" = "sqlite" ] && [ -n "$DB_PATH" ] && [ "$DB_PATH" != ":memory:" ]; then
        DB_DIR=$(dirname "$DB_PATH")
        if [ ! -d "$DB_DIR" ]; then
            echo "Creating SQLite directory: $DB_DIR";
            mkdir -p -m 02770 "$DB_DIR";
            chgrp {{ $serviceowner }} "$DB_DIR" 2>/dev/null || true;
            chmod g+s "$DB_DIR";
        fi
        if [ ! -f "$DB_PATH" ]; then
            echo "Creating SQLite database file: $DB_PATH";
            touch "$DB_PATH";
            chmod 0660 "$DB_PATH";
            chgrp {{ $serviceowner }} "$DB_PATH" 2>/dev/null || true;
        fi
    fi

    if [ -n "$DB_PATH" ] && [ "$DB_PATH" != ":memory:" ]; then
        echo "Running database migrations...";
        php84 {{ $release_dir }}/{{ $release }}/artisan migrate --force
        echo "Migrations done.";
    fi

    CONTENT_SRC=$(grep -E '^CONTENT_SOURCE=' {{ $app_base }}/.env | tail -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'")
    CONTENT_SID=$(grep -E '^CONTENT_SITE_ID=' {{ $app_base }}/.env | tail -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'")
    WEBHOOK_SEC=$(grep -E '^CMS_WEBHOOK_SECRET=' {{ $app_base }}/.env | tail -n 1 | cut -d '=' -f2- | tr -d '"' | tr -d "'")

    if [ "$CONTENT_SRC" = "local" ] && [ -n "$CONTENT_SID" ] && [ -n "$WEBHOOK_SEC" ]; then
        echo "Syncing local content store for site $CONTENT_SID...";
        php84 {{ $release_dir }}/{{ $release }}/artisan content:sync --site="$CONTENT_SID"
        echo "Content sync done.";
    fi
fi
@endtask

@task('cache_remote_release', ['on' => $remote_server])
shopt -s expand_aliases
source ~/.bashrc
echo "Clearing view cache"
php84 {{ $release_dir }}/{{ $release }}/artisan view:clear
echo "Pre-compiling view cache...";
php84 {{ $release_dir }}/{{ $release }}/artisan view:cache
echo "Caching configs...";
php84 {{ $release_dir }}/{{ $release }}/artisan config:cache
echo "Caching routes...";
php84 {{ $release_dir }}/{{ $release }}/artisan route:cache
echo "Done caching ";
@endtask

@task('link_newrelease_on_remote', ['on' => $remote_server])
echo "Deploy new Release link";
cd {{ $app_base }};
[ -d {{ $prev_dir }} ] && unlink {{ $prev_dir }};
[ -d {{ $app_dir }} ] && mv {{ $app_dir }} {{ $prev_dir }};
ln -nfs {{ $release_dir }}/{{ $release }} {{ $app_dir }} && chgrp -h {{$serviceowner}} {{ $app_dir }};
echo "Deployment ({{ $release }}) symbolic link created";
@endtask

@task('link_rollback_on_remote', ['on' => $remote_server])
if [ -d {{ $last_dir }} ]; then
[ ! -d {{ $app_dir }} ] || mv {{ $app_dir }} {{ $prev_dir }};
[ ! -d {{ $last_dir }} ] || mv {{ $last_dir }} {{ $app_dir }};
echo "Reset to last symbolic link";
elif [ -d {{ $prev_dir }} ] && [ ! -d {{ $last_dir }} ]; then
[ ! -d {{ $app_dir }} ] || mv {{ $app_dir }} {{ $last_dir }};
[ ! -d {{ $prev_dir }} ] || mv {{ $prev_dir }} {{ $app_dir }};
echo "Rollback to previous symbolic link";
else
echo "No previous link to rollback";
fi
@endtask

@task('cleanup_oldreleases_on_remote', ['on' => $remote_server])
    echo 'Cleanup up old releases';
    cd {{ $release_dir }} && ls -d release_* | sort -r | tail -n +4
    nohup bash -c "(cd {{ $release_dir }} && ls -d release_* | sort -r | tail -n +4 | xargs rm -rf) > /dev/null 2>&1 &"
    echo 'Remove everything out of the remote temp directory'
    find {{ $tmp_dir }} -type f -name "*.tgz" ! -name "release_{{ $release_hash }}.tgz" -exec rm -f {} \;
    echo "Cleanup up done.";
@endtask

@task('notice_done')
    echo "Deployment ({{ $release }}) done.";
@endtask
