# Keep Flutter plugin and Google Sign-In classes used through reflection.
-keep class io.flutter.** { *; }
-keep class com.google.android.gms.** { *; }
-dontwarn com.google.android.play.core.**
# Phone alerts (flutter_local_notifications stores notification details with Gson).
-keep class com.dexterous.** { *; }
-keep class com.google.gson.reflect.TypeToken { *; }
-keep class * extends com.google.gson.reflect.TypeToken
-keepattributes Signature
