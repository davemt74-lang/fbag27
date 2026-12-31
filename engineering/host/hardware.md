# Fourbag R23 · Host and peripherals

Start on an open bench with a Raspberry Pi 5, 8 GB, its Active Cooler, a 64-bit Linux desktop and the actual pair of cameras. Keep the compact Linux x86-64 option available until the closed-cabinet test passes. These are prototype candidates. No measured Pi frame rate, power draw or cooling performance is claimed.

Use **wiring.svg** for the wiring plan and **components.csv** for quantities and CAD allowances. References such as E02 and V01 match the mechanical assembly and its bill of materials. Connector tags such as J4 and P1 label both ends of each removable harness. The optional devices and alternative host are separate decisions.

## Fit the hardware to the cabinet

- **E01 and E02** hold one computer. Allow 120 × 95 × 55 mm for a Pi carrier, compatible cooler and guards. The fallback body may occupy up to 150 × 150 × 60 mm. Add actual connector projections, mounting feet and cable bends to the mock-up. Retain access to the power button, storage and fan. Keep one tested spare microSD card outside the unit.
- **V01 and V03** each reserve 90 × 36 × 40 mm plus a lens. Verify mount-hole positions on the actual camera. Prefer distinct device identifiers and independently adjustable mounts. Mark the modules BOARD and PLAYER. Start both at 1280 × 720, 30 fps on the bench. Cameras should also support 1080p for comparison.
- **V02** points from (0, 3.5, 51) toward (0, 12, 13) in cabinet inches. **V04** points from (0, 0.7, 76) toward (0, −174, 38). Check the field of view in the selected capture mode. An initial board-camera target is at least 70° horizontally and 43° vertically. Check the top corners, both forward shelf edges, floor immediately below the panel and all five resting centers. Recheck the player camera at the closest and farthest intended throwing distances.
- **D01–D04** reserve a 24 in, 16:9 monitor with an external adapter. Check the real chassis, active image, mounting pattern, HDMI access and lens port against the front mask before cutting. If direct touch is needed, prototype a USB HID infrared frame on the player side of the clear shield. Check that the beams clear the trim. The IR frame and final bracket are outside the current CAD geometry. Keep impact and stray-touch tests separate from the unguarded bench trial.
- **D05L/R** are speaker reservations. A USB audio interface feeds a matched low-voltage stereo amplifier. Verify impedance and enclosure depth before selecting the pair. For an initial bench test, HDMI monitor audio can replace this option.
- **C11 and E05** reserve the rear hatch and exhaust. Confirm fan frame, blades, fasteners, guard, intake area and actual door swing. The cabinet exhaust has a dedicated auxiliary branch. Keep it independent of the Pi cooler.

## Removable harnesses

| Tag | Connection | Check |
| --- | --- | --- |
| J1 | Ethernet to host | Confirm network, HTTPS court access and paired phone operation |
| J2 | Pi micro-HDMI or PC video output to display HDMI | Verify 1080p at cold boot and after sleep |
| J3 | Host USB 3 port to independently powered E03 hub | Verify negotiated link speed and upstream power isolation |
| J4 / J5 | Hub ports 1 / 2 to board / player cameras | Check two simultaneous feeds and confirm roles after reconnect |
| J6 / J7 | Hub ports 3 / 4 to optional touch and audio interfaces | Verify touch coordinates, audio output and idle behavior |
| A1 / A2 | Amplifier to left / right speakers | Verify channel order, vibration and gain |
| F1 | E04 protected DC output to E05 | Verify airflow direction and clearance with the hatch closed |

Bundle signal leads along W01. Route independent adapter outputs along W02. Use W03 for labeled disconnects and service slack. Trial-fit the connectors at C01R (28.6 mm nominal feed opening) and C07 (22.1 mm board-camera opening) before selecting a split gland or removable feed plate. The holes alone do not establish cable fit. Keep all leads outside the board's tilt path and clear of hinges, slots and the exhaust. Check removal of the computer tray without pulling the camera mounts.

### Four independent power domains

| Domain | External adapter | DC planning value |
| --- | --- | ---: |
| P1 | Official 27 W Raspberry Pi USB-C supply at the 5.1 V, 5 A profile | 25.5 W |
| P2 | Matched powered hub adapter, including downstream USB loads | 24 W assumed |
| P3 | Matched monitor adapter | 36 W assumed |
| P4 | Auxiliary supply for a compatible 12 V fan and optional amplifier through E04 | 24 W assumed |

The planning values sum to **109.5 W** for the Pi configuration. A computer with a 65 W adapter in place of P1 gives **149 W**. These sums describe independent DC allowances. They do not predict wall power or authorize combining adapter outputs. Keep mains equipment outside the cabinet. Use matched external supplies and verify all actual ratings, branch protection, connector polarity and startup loads before energizing the prototype. The 1.2 m captive Pi supply lead needs a physical reach check.

The Pi 5 shares its USB peripheral budget with its fan header. With a detected 5 A supply the available budget is 1.6 A. A 3 A supply restricts that budget to 600 mA. Use an independently powered hub that prevents feeding current back to the host. Budget each downstream port and the hub's shared output separately. A 24 W adapter label alone does not establish available USB current.

## Decide between Pi and x86

1. **Baseline.** Save a hardware snapshot with `python3 unit_host.py report --output before.json`. Confirm the actual screen and two distinct UVC devices. The snapshot counts USB video parents. It cannot verify that either stream is usable. Record the OS, browser, camera models, input formats, room temperature and display settings.
2. **Stream test.** Verify simultaneous 720p30 capture before loading the game, then inspect the actual negotiated streams in play. At two bytes per pixel, two uncompressed 1280 × 720 feeds at 30 fps would need about 885 Mbit/s of payload. That exceeds one 480 Mbit/s USB 2 link. A USB 3 hub can still place USB 2 cameras on one USB 2 path. Try a supported compressed mode such as MJPEG or true SuperSpeed cameras. Check the bus layout and CPU cost. If necessary, trial J5 on the second host port after checking the host current budget. On Linux, `lsusb -t` and `v4l2-ctl --list-devices` can help identify the paths when installed.
3. **Run the complete load.** Use the protected display, two camera views, real-board scoring, animated court, connected phone and spectator. Run for 30 minutes with the service hatch closed in a supervised test. Proposed acceptance targets are 30 rendered fps or better during play, no camera disconnects, no browser restart and no new undervoltage or throttling indication. Record the sustained frame rates separately for capture, tracking and display. Save a second snapshot under a fresh filename with `python3 unit_host.py report --output after.json`. Missing temperature or power telemetry is unverified. Inspect the vendor's monitoring tools for those fields.
4. **Physical targets and restart.** Compare at least ten clearly visible placements at each shelf and ten misses with a manual log. Review any mismatch before approving the map. Test overlapping bags and camera movement separately. Disconnect one camera at a time, reconnect it and check role assignments. Cold boot three times. Confirm that the board view never becomes the player view. Repeat the camera map after changing shelf variants.
5. **Decision.** Keep the Pi if the complete load passes the agreed tests. Resolve optics, USB congestion or inadequate cooling first. If compute or rendering remains limiting, retest the 16 GB x86-64 alternative on the same monitor and cameras, with the same release, settings and trial sequence.

## Manufacturer references

- [Raspberry Pi 5 specifications and cooling options](https://www.raspberrypi.com/products/raspberry-pi-5/)
- [Raspberry Pi 27 W USB-C supply specifications](https://www.raspberrypi.com/products/27w-power-supply/)
- [Raspberry Pi hardware documentation, USB power and back-powering](https://www.raspberrypi.com/documentation/computers/raspberry-pi.html)
