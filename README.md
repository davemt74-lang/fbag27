# Fourbag R21.1

Fourbag is a browser-based 3D beanbag game for one to four players. Play 10 Frame, 35 High or Astro. Use the court controls, scan a player QR code to throw with your phone, or track a real board with a camera.

## Installation

Download [Fourbag-R21.1-Full-Install.zip](https://github.com/davemt74-lang/fbag27/releases/download/R21.1/Fourbag-R21.1-Full-Install.zip). It contains all nine deployable files at the archive root. See [Start-Here.txt](Start-Here.txt) for hosting requirements, installation, troubleshooting and upgrades.

- **New installation** — Use an HTTPS host with PHP 8.1 or later, PDO MySQL and file sessions. Create the database and its user. Extract the ZIP into the document root, remove the uploaded ZIP and open `install.php` to test the connection and create the first administrator. Keep the site private until setup finishes.
- **Upgrade from R20.2 or R21** — Back up the public files, private folder and MySQL database. Replace the nine public files, keep the existing storage and refresh the court. Issue new controller QR codes. There is no schema change.
- **Backups** — Keep `.fourbag-private` outside the document root and out of version control. It includes bag designs, credit records and any key configured in Admin. Back it up with the database.

## Player alignment and motion

- Try a smooth forward throw at **70–80% energy** from 15 ft. The phone gives medium swings more carry and preserves full-power speed. Timing and angle still matter.
- Choose **Align** on the active phone or court between throws. Step left or right by 3 inches at a time, up to 18 inches in either direction. Turn in 0.5° steps or drag the slider for finer control within ±10.5°.
- **Face center** keeps your position and points you back toward the middle shelf. **Reset stance** returns you to the middle of the line. Each seat remembers its own stance for the match.
- Recenter with the phone in your normal starting pose. If right turns still move your sight left, select **Align → Reverse horizontal motion → Apply alignment** on that phone. Touch aim is unchanged.

## First game

1. Start a Phone match at 15 ft. Keep the phone and court on the same Wi-Fi and scan a new QR code for each player.
2. Enable phone motion and set the initial pose. To personalize the power curve, record gentle, normal and firm throws.
3. Keep hold of the phone throughout the swing. Lift only your thumb from Grip to release the virtual bag.

**Direct** indicates an established WebRTC data connection. With both pages open and the local network intact, it can continue through a short server interruption. **Relay** requires the server. Wait for pending results to sync before closing the court.

## Bag studio

Choose a saved player in **My players** and open **Bag studio**. Accounts share three design credits across their players. Administrators can grant additional credits. Equip saved designs at any time.

To enable image generation, use **Admin → AI bag designs → Settings** or the `FOURBAG_OPENAI_API_KEY` server environment variable. Image requests use the site's paid OpenAI account. Keep API credentials on the server.

## Release verification

`Fourbag-R21.1-Full-Install.zip` contains 11,196,714 bytes. Its SHA-256 checksum is `d1045d462f59a0d1473e4e8559d6e53aa281e437906900536a5ca3392650c810`.

Browser tests used simulated phone sensors and a local image provider fixture. Verify motion behavior on your own phone and image generation with your configured OpenAI account.
