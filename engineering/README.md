# Fourbag R23 · Prototype kit

Start with [cabinet.html](cabinet.html) in a desktop browser with WebGL. The viewer is self-contained. Drag the assembly to orbit, use the mouse wheel to zoom and select a part to read its stock dimensions. Compare the two shelf positions and switch to the board, player, computer and pivot inspections. The service slider shows the proposed tilt with the upper pins withdrawn. Measurements from the drawing and solid models take precedence over the display mesh.

| Step | Open | Decision |
| --- | --- | --- |
| 1. Check the housing | [Drawing](mechanical/Fourbag-R23-Layout.svg) and [mechanical notes](mechanical/README.md) | Confirm 36 × 30 × 80 in, player reach, screen visibility, cabinet stability and service access at full size. |
| 2. Compare the targets | Fourbag-R23.step and Fourbag-R23-level.step in mechanical | The main plates are perpendicular to a board pitched 60° from the floor. They rise 30° relative to level. Compare a physical shelf of each type with real bags before selecting the plates. Keep the simulator's current landing surfaces unchanged. |
| 3. Fit the electronics | [Wiring](host/wiring.svg), [parts](host/components.csv) and [interfaces](host/hardware.md) | Check the actual camera views with the board, display, shield and lighting present. Substitute vendor dimensions before cutting. |
| 4. Qualify the computer | [Linux setup](host/README.md) | Start on the Pi 5 with both cameras and a real phone. Repeat on the alternate computer if it cannot sustain play. Record results on the [bench sheet](bench.csv). |
| 5. Validate play | [R22.3 gameplay](Gameplay-guide.md) | Check motion tracking, timing, coaching, camera scoring and manual corrections on the installed R23 game. |

The website installer is a separate download. Keep this kit off the web server. These drawings describe a prototype for engineering review. Loads, securing mechanisms, tipping, cable protection, electrical design and temperature require verification before fabrication and use. No automatic return or moving floor is planned.
