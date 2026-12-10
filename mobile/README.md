# UniGo mobile apps (Flutter)

One codebase, two Play Store apps:

| App | Entry point | Android flavor | Package |
|---|---|---|---|
| **UniGo** (passengers) | `lib/main_passenger.dart` | `passenger` | `com.unicorntravelandtourism.unigo` |
| **UniGo Pilot** (drivers) | `lib/main_pilot.dart` | `pilot` | `com.unicorntravelandtourism.unigo.pilot` |

Both talk to the website's JSON API (`api/app.php`). Setup, signing and Play Store steps: `docs/APP-GUIDE.md`.

```bash
flutter run --flavor passenger -t lib/main_passenger.dart
flutter run --flavor pilot -t lib/main_pilot.dart
```
Optional build settings: `--dart-define=API=https://…` (server), `--dart-define=GOOGLE_SERVER_CLIENT_ID=…`, `--dart-define=BUILD=<n>`.
