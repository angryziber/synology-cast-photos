Cast photos from NAS directly to TV in 4K/UHD
=============================================

Cast photos & videos stored on a NAS directly to Google Chromecast or Android TV.

This is like having a huge photo frame in the house - images are shown in random order by default.
A good way to break your photo collection free.

![Android TV casting images](tv.jpg)

## Required hardware

- *Synology NAS* device (or any other server containing photos and running PHP)
- *Google Chromecast* dongle for your TV or *Android TV device*

## Components

* [sender/](sender/) - *Chromecast sender*, use it to start and control the show from Google Chrome, Chromium, Brave or other derived browser.
  It [looks like this](https://keks.ee/synology-cast-photos/sender/), but you need to deploy your own.
* [receiver/](receiver/) - *Chromecast receiver* - will run on Chromecast dongle/Android TV, or use it stand-alone for in-browser slideshow.
* [backend/](backend/) - PHP scripts for listing and serving the actual photos & videos from NAS, or any other php-enabled server.
* `config.php/js` - each directory has a config file, where you can define paths of photos on your server and other options

## 4K/UHD TVs and Chromecast Ultra

Android TVs and Chromecast Ultra still cannot display any non-video content above FullHD 1080p.
2160p resolution is only used for compatible videos, any other elements of receiver are downscaled, including images.

In order to display images at full TV resolution, they are converted to 1-frame mp4 videos using `ffmpeg`, see [photov.php](backend/photov.php).
Set `mode: 'img'` in [receiver/config](receiver/config.js) if you are fine with 1080p resolution or cannot use `ffmpeg`.

Since DSM 7.2.2 the built-in `ffmpeg` no longer supports video acceleration, so for Synology you need to install the
`ffmpeg` package from [SynoCommunity](https://docs.synocommunity.com/user-guide/installation/) to use photov (video mode).
The binary location is configurable with `$ffmpeg` in [backend/config.php](backend/config.php), by default `/usr/local/bin/ffmpeg8`.

## Installing on Synology NAS

- Enable *Web Station* in DSM web interface
- Create PHP 7 or 8 profile in Script Language Settings
- Add your photos and videos and tmp directories to PHP open_basedir - otherwise they won't be accessible to PHP
  e.g. `/volume1/web:/volume1/photo:/volume1/video:/var/services/tmp`
- Copy/clone this repository to the *'web'* directory on your NAS
- Review `backend/config.php` and set correct paths of your photos and videos.
- Create a file `php-access-token.txt` in your photos_list_dir, specify there whatever password you will use for listing of your directories, or use an empty string in `backend/config.php`. Sender will ask for it when used for the first time.
- Enable DynamicDNS/Quick Connect, and request a Let's Encrypt *https* certificate in DSM - casting requires a secure
  page, so the sender must be opened via **https://your-nas.synology.me/sender/**
- Open **https://your-nas.synology.me/sender/** in your browser, start casting!
- Or open **https://your-nas.synology.me/receiver/** to watch photos in the browser (Use Esc key to specify the directory to watch)

In the path field you can combine multiple folders with `+` and exclude folders containing a substring with `-`,
e.g. `2024+2025+2026-Turkey` shows photos from 2024, 2025 and 2026, but not from folders containing `Turkey`.

Note: casting does not work when the sender is opened over plain **http://** - Chrome and other Chromium-based browsers
(including Brave) do not expose the Cast API to insecure origins, and the sender will say that HTTPS is required.
For testing without a certificate, mark the origin as secure via `chrome://flags/#unsafely-treat-insecure-origin-as-secure`
or open **http://localhost** on the NAS itself.

Note: backend PHP scripts can take advantage of [rawfs](http://github.com/angryziber/rawfs) running on the NAS making it
possible to cast raw (e.g. Canon CR2) photos directly, without converting them to jpeg first. This is not needed if your photos are already
in jpeg format.

Videos are streamed directly without transcoding, so your Chromecast must support their format. H264 works the best across devices.
Newer TVs and Chromecast Ultra do support VP9 and HEVC/H265 as well.

There is also an [Android sender app](https://github.com/angryziber/synology-cast-photos-android) for controlling the casted photos instead of *html sender*.

### Older Synology devices

If you own an older Synology with simple CPU that cannot resize/convert photos, set mode to 'img' in `receiver/config.js`.

E.g. on DS212j resizing a photo from Canon 5D mk2 takes about a minute with imagemagick, while Chromecast downloads 2.5Mb
over local Wi-Fi and fits the same image to the screen in just a couple of seconds.

Note, in the Releases there is an ARMv5 binary of ffmpeg that supports H264 encoding. It's slow, but works.

### Registering your own Chromecast appId (optional)

Chromecast receivers need to be registered with Google to get an *appId*.
I have already registered one that anyone can use, specified in [sender config](sender/config.js) -
it will load the receiver hosted on Github first, and then the sender will tell it to redirect to your own NAS (same origin that you use to access the sender).

If you want, you can also [register your own Chromecast receiver app](https://cast.google.com/publish/) with Google pointing to **http://your-nas-ip/receiver/**
You will need to pay Google $5 for the privilege, but it will also be possible to register your Chromecast device for testing,
enabling remote debugging/inspection and use of http (insecure) links.
