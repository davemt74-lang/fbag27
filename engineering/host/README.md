# Run one Fourbag game unit

Start with the [electronics design](hardware.md), [wiring plan](wiring.svg) and [component list](components.csv). This package is the browser launcher and hardware check for an existing Linux desktop. Install a supported 64-bit desktop OS with its normal Chromium package, Python 3.10 or newer, a graphics driver and working video permissions. Use a dedicated standard desktop user. The game, PHP services, account storage and MySQL stay on the HTTPS site. Only the browser, local camera access, cached choices and diagnostic tools run on the unit. The game depends on a network connection to that host.

## First boot

1. Install the R23 web ZIP on the HTTPS host. Open the court normally and check the title. For testing, keep the game under a separate origin from production and use test accounts.
2. Keep this directory in a stable location on the computer. Run the following in a terminal here. Replace the example host and folder with your own deployment.

```sh
python3 test_host.py
python3 unit_host.py report --output before.json
python3 unit_host.py run --dry-run --url https://example.org/fourbag/
python3 unit_host.py run --url https://example.org/fourbag/
```

3. The launcher opens the public court in a separate profile with `v=23&unit=r23`. Use an HTTPS folder ending in a slash or its index.html. Only localhost can use HTTP. Keep account details, pairing links and watch codes out of startup. The launcher leaves browser permission prompts intact. Grant camera permission while servicing the unit. Use HDMI or USB for sound and verify audio routing in desktop settings.
4. Start a game with guest names. Use Track to choose board and player inputs. Verify the downward camera sees all five targets and the other sees both hands across the intended throwing area. The remember option stores browser device choices on this computer. Recheck the assignments after changing hardware or clearing browser permissions. Map manually if required. Confirm centers using real bag positions, remove the bags, then capture the empty board. Validate with each shelf and a miss. Confirm the manual scoring path with the cameras stopped.
5. Use a separate service browser for Admin. Sign out after testing. Leave the play profile signed out of administration. Kiosk mode is full screen, not an operating system access control. Use a managed desktop for unattended play. Keep a service keyboard available during commissioning. Alt+F4 normally ends a clean session. A nonzero browser exit triggers at most three retries with increasing delays. End the launcher with Ctrl+C in its terminal. Shut down from the OS before disconnecting power.

## Diagnostics

Open **Admin → Cabinet → Open JSON** in a service browser. Read the snapshot file locally. Compare before and after a complete trial using a new filename each time. Existing reports are never overwritten. A dash means unavailable. Linux video nodes are grouped by their physical USB parent. One device with multiple video interfaces counts once. The count alone cannot confirm the contents, FPS or simultaneous operation of either feed. The thermal reading is the highest reported CPU, SoC or package temperature. On a supported Pi the report includes the raw `vcgencmd get_throttled` result, including any historical flags. Follow the [vendor flag table](https://www.raspberrypi.com/documentation/computers/os.html#vcgencmd) if any flags appear.

The report excludes hostnames, camera serials, frames, MAC addresses, accounts and URLs. The script opens no network port. To test FPS, stop the game cameras, open Cabinet on the unit, select the two inputs and choose **Test both**. Stop the test before returning to play. Run the complete trial in hardware.md with the actual cabinet closed and compare behavior to the open bench.

## Optional desktop startup

After a successful manual run, on a desktop that honors XDG autostart, run the following as the game user. The first command registers the absolute launcher path for the next graphical login. The second line is the removal command, to run later.

```sh
python3 unit_host.py enable --url https://example.org/fourbag/
python3 unit_host.py disable
```

The managed file is `fourbag-r23.desktop` in the user's XDG autostart folder. The public URL and dedicated Chromium profile remain in `~/.local/share/fourbag-r23` when disabled. Disabling does not erase data. This tool leaves login, display sleep, updates and reboot policies to the operator. Verify startup by logging out and in.

If the desktop uses a compositor startup file instead, use the desktop's existing startup method to run the manual command once per login. On labwc, follow the [Raspberry Pi kiosk guide](https://www.raspberrypi.com/tutorials/how-to-use-a-raspberry-pi-in-kiosk-mode/) for the correct autostart location. Preserve all existing lines and add one line with the absolute path, for example `/usr/bin/python3 /home/game/fourbag/host/unit_host.py run --url https://example.org/fourbag/ &`. Remove only that line to undo it. Choose a single startup method. A lock prevents a duplicate launcher.
