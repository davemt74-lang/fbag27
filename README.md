# Fourbag R23.1

[Full installer](https://github.com/davemt74-lang/fbag27/releases/download/R23.1/Fourbag-R23.1-Full-Install.zip) · [Admin guide](tests/R23.1.md) · [Parts catalog](engineering/builder/catalog.json) · [Wiring](engineering/builder/wiring.svg) · [Cut plan](engineering/builder/cuts.svg)

Use **Admin → Game Builder** to configure a single prototype and save private estimates. See the [cabinet stock plan](engineering/builder/mech.md) and [camera and touch comparison](engineering/builder/optic.md). The R23.1 wiring plan supersedes the older R23 connection example. The R23 engineering kit below contains the mechanical STEP models and Linux launcher. R23 gameplay and throwing physics remain unchanged.

## R23 game and engineering kit

Fourbag is a 3D beanbag game for one to four players. Play 10 Frame, 35 High or Astro, practice with a phone in Throw Lab, or share a live spectator view of a physical board.

[R23 game installer](https://github.com/davemt74-lang/fbag27/releases/download/R23/Fourbag-R23-Full-Install.zip) · [Engineering kit](https://github.com/davemt74-lang/fbag27/releases/download/R23/Fourbag-R23-Engineering.zip) · [Release notes](tests/R23.md) · [Installation guide](Start-Here.txt)

R23 is a prerelease on `development/r22`. It combines [R22.3 gameplay](engineering/Gameplay-guide.md) with [single-unit CAD and electronics](engineering/README.md). The default game still uses the established throw model, scoring and Easy throws option. Use **Admin** on the home screen after admin sign-in. For the physical unit start at `index.html?v=23&unit=r23`. View the design at `cabinet.html`. The mechanical and computer packages are for bench qualification.

### Phone and motion features

- Turn on **Shot stats** in the phone player menu. Check energy, bag joules, wrist speed and signed release timing during play. The settled card adds roll, launch angle, speed and spin. Reopen **Last shot** to see arm speed, momentum and efficiency. **Coaching** works independently.
- With **Side** selected in Throw Lab, swing with a level phone. Compare this with a small wrist adjustment and a wide rotating backswing. The avatar uses a separate visual pose for the elbow, shoulder, hips, knees and balance arm.
- From the phone’s arm icon, try **Learn my avatar range**. Review three practice sweeps before applying a visual adjustment. Undo or clear it at any time. The Grip marker shows your locked aim.
- Use **Motion** to pause on each part of the backswing. Compare raw and mapped tilt, arm target and visible wrist. Shading marks missing or stale samples. Turn off **Keep motion in this tab** to clear recordings. Use **Save motion JSON** for the selected trace. Compare labels fallback animation as reconstructed.
- For camera play, the court prepares a likely path from the tracked landing. It keeps the score hidden through the approach and shows the result at contact. A second view can improve the stance estimate. This animation has no effect on the official score.

### Starting pose and live arm

Enable Motion and choose **Arm down**. The wireframe mirrors your throwing hand and shows which way to point the phone. Hold still for about a second after the countdown. Check the measured tilt and steady time. **Comfortable** is an alternate screen-up start.

For a personalized forward hold, reopen the arm icon after Arm down and choose **Ready**. Hold your elbow at about 90° with your forearm forward. This optional step maps the phone’s rotation to the avatar’s elbow bend. It leaves the neutral angle and power calibration intact. The phone can measure its own tilt and stability. Elbow position is estimated.

In Throw Lab, choose Side. Raise your forearm, lower it and swing back without Grip. The live wrist continues past the old 43° limit. A separate preview coordinate drives the avatar while the existing throw samples drive release and scoring.

### Phone alignment

The phone stays at 1× during normal touch play, including repeated taps, pinch gestures and account entry. The controller still adjusts to portrait and landscape. Open menus scroll with one finger.

After a saved step or turn, the previous release marker clears and the live guide starts at the confirmed stance. The court and phone use the same Touch calibration for the idle ring. A swing still shows a separate curve from the throwing hand. These are display changes. The original launch, flight and scoring calculations stay in place.

## Installation

- **Upgrade** — Finish the current game. Back up the document root, private folder and database. Extract all eleven files together into the document root. Leave the private directory and database in place. Upgrades from R21.3 or R22 require no schema change. Remove the uploaded ZIP, clear cached HTML and open `index.html?v=23`. Check for R23 on both devices and scan fresh player QR codes.
- **Fresh install** — Use an HTTPS host with PHP 8.1 or later, PDO MySQL and file sessions. Create an empty database and a dedicated user. Upload the eleven files and visit `install.php` to check the connection and create the first administrator. Keep the site private until setup finishes.
- **Rollback** — Restore the backed-up public files together between games. Keep existing player data and issue new links. Keep `.fourbag-private` outside the document root and out of version control.

## First phone game

1. Start Throw Lab at 15 ft. Pair the active phone with its QR code. Allow motion and capture your starting pose. **Easy throws** starts off for each new match.
2. Use **Step**, **Rotate** or **Align** on the phone. Face center keeps the sidestep. Reset stance clears both offsets. The court shows live aim. If lateral motion is reversed, check **Align → Reverse horizontal motion** on that phone.
3. Hold the phone securely. Keep your thumb on Grip for the backswing, then lift only your thumb during the forward swing.
4. Open the player icon on the phone to set **Coaching** and **Shot stats** independently. Both start on. A temporary card reports your own settled shot. Reopening the menu gives access to your player account.
5. To investigate a miss, open the throw in **Compare**. Review aim at Grip and lift, contact, slide, support and score changes. Use **Setup → Motion diagnostics** to download the active seat’s recent summaries.

**Direct** can continue on an established local connection through a brief server interruption. **Relay** needs the server. If a shot is pending, let the court confirm it. An unresolved throw after a refresh needs a decision at the court. Check the last confirmed result before resuming.

## Physical board and online presentation

Map a clear board, enable **Auto score** and share the spectator link. Throw one bag at a time. The host confirms the result before showing the swing. The court uses the visible approach and final position to estimate the release side, contact point and arc, then plays the throw forward to that result. A centered, front-facing player camera can improve the timing and stance estimate. A single view leaves depth uncertain. The replay cannot award a second score.

Use **Review** or **Undo** to correct a detection. Check the camera against real throws before relying on it in a competitive game.

## Bag studio

Choose a saved player in **My players** and open **Bag studio**. Accounts share three design credits across their players. Administrators can grant additional credits. To enable image generation, use **Admin → AI bag designs → Settings** or the `FOURBAG_OPENAI_API_KEY` server environment variable. Image requests use the site's paid OpenAI account. Keep credentials on the server.

## Run the regression suite

With a full checkout of the development branch and Node.js 22, run the following from the repository root. The tests use the R21.3 court and subsequent releases as references. They do not require a live game or an account.

```sh
baseline=$(mktemp -d)
git show 6fade36a6468e370c0e95e1c7e9912b3ce1291d6:index.html > "$baseline/index.html"
bash tests/check.sh "$baseline"
git show R22:index.html > "$baseline/index.html"
node tests/alignment221.js index.html phone.html "$baseline/index.html"
git show R22.1:index.html > "$baseline/index.html"
node tests/visual222.js . "$baseline"
node tests/cal222.js .
node tests/cam222.js .
node tests/stats222.js .
php tests/stats222.php .
git show R22.2:index.html > "$baseline/index.html"
node tests/gameplay23.js . "$baseline"
python3 tests/admin23.py .
php tests/sql23.php .
python3 engineering/host/test_host.py
python3 tests/unit23.py
```
