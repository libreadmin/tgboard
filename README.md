### A PHP Telegram Manager


### Registor A App To Get API and API_HASH
https://my.telegram.org/auth


### cd dir and then create patch file
```bash
$ cd source dir
$ diff -Naru file_original file_updated > file.patch
```
### Apply the Patches
```bash
$ composer update # or composer update
```

### start websocket service
```bash
$ php artisan reverb:start
```

### config supervisor

#### open inet_http_server
#### include files in `storage/app/supervisor.d/*.conf`
