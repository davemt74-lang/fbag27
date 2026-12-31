# Fourbag R23 · Single game unit

Open **Fourbag-R23-Layout.svg** for the front elevation, side section, target table and component key. Open **Fourbag-R23.step** for the primary solid assembly in a CAD application. The **level** files hold an alternate set of plates and gussets for a physical comparison. Collect the bags by hand between turns.

This is a prototype layout for fit, motion and camera trials. Mounts, joints, latches and electrical components are represented by envelopes or preliminary geometry. Release for fabrication requires detailed engineering, a prototype and a review of stability, structural loading, impact protection, moving clearances, thermal performance and electrical safety.

## Included references

| File | Use |
| --- | --- |
| Fourbag-R23.step | 85 labeled items with 91 solids. Main landing surfaces extend perpendicular to the board. |
| Fourbag-R23-level.step | Same cabinet and five board attachment marks with horizontal landing surfaces. |
| Fourbag-R23-Layout.svg | Dimensioned concept drawing. Read the dimensions directly. |
| Fourbag-R23-Profiles.dxf | Editable 1:1 inch side panels, pin centers, board artwork, shelf lines and both shelf profiles. |
| Fourbag-R23-BOM.csv and Fourbag-R23-level-BOM.csv | One row per item. IDs match the viewer and STEP model. Stock sizes omit allowances for finishes, joints and tolerances. |
| Fourbag-R23-checks.json and Fourbag-R23-level-checks.json | Measured model bounds, intersection checks, pin sweep, camera projections and re-import results. |
| cabinet.py, draw.py | Editable CadQuery and drawing sources. JSON files are triangulated viewer geometry. |

A .step.gz file is a compressed STEP. If the archive contains the compressed version only, expand it once before importing. STEP uses **millimeters**. The drawing, profile DXF, code dimensions and viewer JSON use **inches** unless marked otherwise. Confirm the imported height is **2,032 mm** or **80 in**.

## Design basis

The working envelope is **36 W × 30 D × 80 H in**. Dimensions other than the game geometry are design choices to verify with a full-size mock-up. There is one stationary cabinet, one play opening and a hand-cleared board. There is no lift, powered bag return or moving floor.

The origin is the center of the front edge at floor level. X points right when facing the game, Y into the housing and Z upward. In the play position the front lower edge of the playing face is at XYZ **(0, 6, 2.875)**. The 24 × 24 × 0.75 in panel rests at 60° to the floor. Its 3 in deep rear frame uses 0.5 in walls. At 60° the panel and frame project 1.875 in below the face datum, leaving **1.000 in** to the floor at the lowest back edge.

The five marks use the R22.2 target coordinates measured from the lower edge along the face. Their width and projection remain the same in both alternatives. The three large plates are 0.25 in thick and the upper pair are 0.1875 in thick. On the primary assembly the free ends rise **30° above horizontal**. On the level trial the top faces stay horizontal. Both use pairs of 0.14 in gussets.

| Target | X from center | Up face | Width | Projection |
| --- | ---: | ---: | ---: | ---: |
| Lower left | −6.70 | 5.55 | 6.00 | 5.50 |
| Lower right | 6.70 | 5.55 | 6.00 | 5.50 |
| Center | 0 | 18.00 | 6.50 | 6.00 |
| Upper left | −8.00 | 20.60 | 2.65 | 3.00 |
| Upper right | 8.00 | 20.60 | 2.65 | 3.00 |

The digital game uses level shelf collisions and a front datum of 3.00 in. The physical frame sits 0.125 in lower. R23 keeps the existing throw model. Mark the actual resting position of a test bag on each physical shelf. Recheck the map after changing a shelf, camera, board angle or lens crop. A physical bag can slide, bounce or bridge a target differently on the two variants.

## Board motion and service

A 1 in square hollow bar sits across the frame inside the lower rails. Its X-axis pivot is at **Y 9.19856, Z 3.91506**. Lower inserts and trunnions support the cradle. The upper lock sockets are 18.5 in from the pivot. The DXF shows the two upper pin stations in each cheek. The service study moves the top of the board toward the player and the bottom toward the rear. The 72° position is for inspection only. The board stays locked at 60° for play.

The CAD sweep assumes withdrawal of both upper lock assemblies (M08 and M09), with the cradle independently supported. Full shaft withdrawal needs more than 7.56 in of lateral travel on each side. The current model omits the service support, intermediate locks, retainers, reinforcement plates, positive mechanical stops, pinch guards, fastener threads and the production tolerance stack. Engineering those details precedes any physical movement test. The small nominal gaps around the wings and top deflector need revision after measuring flex and manufacturing variation.

C11 is the rear service door. H01 and H02 represent hinge axes and H03 represents the latch volume. The hole in the right cheek reserves a cable entry. The tray, harness, fan and low-voltage distribution occupy the upper rear. The service tray is a removable concept. Verify actual hinge hardware, extraction path, rear working space and cable strain relief before cutting material.

## Electronics and optical coordinates

| Item | Nominal position or reservation |
| --- | --- |
| Board lens | (0, 3.5, 51), aimed at (0, 12, 13) |
| Player lens | (0, 0.7, 76), aimed at (0, −174, 38) |
| Camera housing | 90 × 36 × 40 mm body plus lens, one per view |
| Screen | 24 in diagonal, 16:9 active area about 20.918 × 11.766 in centered at (0, 0.94, 65.5) |
| Host E02 | One 150 × 150 × 60 mm small computer, or one 120 × 95 × 55 mm Raspberry Pi case inside the same allowance |
| Rear service | E03 powered USB hub, E04 low-voltage distribution, E05 upper fan, W01–W03 signal and power routes |

D01 reserves a 0.25 in clear front shield with speaker slots and a lens opening. Screen touch performance through this material, reflectance, camera protection and optical distortion require bench testing. D02 is a placeholder body. Select the panel and verify connectors, mount spacing, active area and any touch overlay before making the final mask. Cooling and power components are volume reservations. The model omits a production wiring diagram, battery, exposed AC wiring and power supply internals.

The central ray study uses the play position, unobstructed space and a pinhole lens. Half-image angles to each mark are recorded in the checks file. The full geometric minimums to cover the sampled points are **43.81° H × 30.66° V** for the board and **17.98° H × 24.54° V** for the selected player envelope at 15 ft. Actual cameras need additional margin. Verify the recorded field at the intended resolution, including any cropping. The player sample extends 27 in each side of center and from the floor to 76 in above it. Re-aim for other distances or taller players. Test glare, occlusion by existing bags, camera movement and corners of all five targets. The study excludes camera hardware, transparent guards and decorative paint from the ray intersections.

## Verification and regeneration

The two STEP imports each returned 91 valid solids within a **914.4 × 762 × 2,032 mm** envelope. The source checks every pair of initial solid envelopes, computes intersections of possible overlaps and samples the moving cradle against stationary parts at each whole degree from 61° to 72°. No solid penetrations above 0.000001 cubic inch were found in the tested states. Sampled floor clearance was at least 1.000 in. Each variant passed ten board rays and four player rays. These tests do not certify continuous clearance, fitness for public use or a real camera's accuracy.

Use Python 3.10 or later in an isolated folder. The supplied drawing uses the R23 dimensions and labeling. Update its dimension labels and layout after changing cabinet size. The profile file is a reference for detailing. It omits machining offsets, joining allowances, slots, guard dimensions and final fastener patterns.

```sh
python -m pip install cadquery==2.7.0 ezdxf==1.4.5
python cabinet.py
python cabinet.py --level
python draw.py
```

Keep both JSON meshes beside the scripts when generating the drawing. The **--fast** option creates preview meshes and BOMs only. Run both full geometry checks before using a changed design for a physical mock-up.
