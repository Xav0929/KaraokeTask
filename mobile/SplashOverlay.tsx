import { useEffect, useRef, useState } from 'react';
import { Animated, Easing, Image, StyleSheet, Text, View } from 'react-native';

const API_URL = (process.env.EXPO_PUBLIC_API_URL ?? 'http://localhost:8000/api').replace(/\/$/, '');
const GLOW = [780, 680, 580, 490, 410, 340, 280, 230];
const MIN_MS = 2400;
const MAX_MS = 20000;
const REQUEST_MS = 12000;
const STEPS = [
  { path: '/categories', upTo: 35, label: 'Connecting to Awitify…' },
  { path: '/songs', upTo: 92, label: 'Loading the song library…' },
];

async function hit(path: string): Promise<boolean> {
  const ctl = new AbortController();
  const timer = setTimeout(() => ctl.abort(), REQUEST_MS);
  try {
    const res = await fetch(API_URL + path, { headers: { Accept: 'application/json' }, signal: ctl.signal });
    await res.text();
    return res.ok;
  } catch {
    return false;
  } finally {
    clearTimeout(timer);
  }
}

export default function SplashOverlay() {
  const [visible, setVisible] = useState(true);
  const [shown, setShown] = useState(0);
  const [status, setStatus] = useState(STEPS[0].label);
  const [failed, setFailed] = useState(false);
  const fade = useRef(new Animated.Value(1)).current;
  const pop = useRef(new Animated.Value(0)).current;
  const copy = useRef(new Animated.Value(0)).current;
  const pulse = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.spring(pop, { toValue: 1, friction: 6, tension: 70, useNativeDriver: true }).start();
    Animated.timing(copy, { toValue: 1, duration: 650, delay: 350, easing: Easing.out(Easing.cubic), useNativeDriver: true }).start();
    const ring = Animated.loop(
      Animated.sequence([
        Animated.timing(pulse, { toValue: 1, duration: 1300, easing: Easing.out(Easing.quad), useNativeDriver: true }),
        Animated.timing(pulse, { toValue: 0, duration: 0, useNativeDriver: true }),
      ]),
    );
    ring.start();
    return () => ring.stop();
  }, []);

  useEffect(() => {
    let alive = true;
    let leaving = false;
    let finished = false;
    let bad = false;
    let target = 0;
    let current = 0;
    let ceiling = STEPS[0].upTo - 4;
    const started = Date.now();

    const leave = (wait: number) => {
      if (leaving) return;
      leaving = true;
      setTimeout(() => {
        if (!alive) return;
        Animated.timing(fade, { toValue: 0, duration: 450, useNativeDriver: true }).start(() => setVisible(false));
      }, wait);
    };

    const tick = setInterval(() => {
      const ready = finished && Date.now() - started >= MIN_MS;
      if (ready) target = 100;
      else if (ceiling > target) target += (ceiling - target) * 0.02;
      const gap = target - current;
      if (gap > 0) current = Math.min(target, current + Math.max(gap * 0.14, 0.15));
      const next = Math.floor(current);
      setShown((n) => (n === next ? n : next));
      if (ready && current >= 100) leave(bad ? 1500 : 350);
    }, 50);

    const force = setTimeout(() => {
      if (finished) return;
      finished = true;
      bad = true;
      setFailed(true);
      setStatus('Slow connection. Opening the app…');
    }, MAX_MS);

    (async () => {
      for (const step of STEPS) {
        if (!alive || finished) return;
        setStatus(step.label);
        ceiling = step.upTo - 4;
        const ok = await hit(step.path);
        if (!alive || finished) return;
        if (!ok) {
          bad = true;
          break;
        }
        target = Math.max(target, step.upTo);
      }
      if (!alive || finished) return;
      finished = true;
      if (bad) {
        setFailed(true);
        setStatus("Couldn't reach the server. Opening the app…");
      } else {
        setStatus('Ready');
      }
    })();

    return () => {
      alive = false;
      clearInterval(tick);
      clearTimeout(force);
    };
  }, []);

  if (!visible) return null;

  const ringScale = pulse.interpolate({ inputRange: [0, 1], outputRange: [0.8, 2] });
  const ringOpacity = pulse.interpolate({ inputRange: [0, 1], outputRange: [0.5, 0] });
  const logoScale = pop.interpolate({ inputRange: [0, 1], outputRange: [0.4, 1] });
  const copyShift = copy.interpolate({ inputRange: [0, 1], outputRange: [16, 0] });

  return (
    <Animated.View style={[s.overlay, { opacity: fade }]}>
      <View style={s.hero}>
        {GLOW.map((d) => (
          <View key={d} style={[s.glow, { width: d, height: d, borderRadius: d / 2 }]} />
        ))}
        <Animated.View style={[s.ring, { opacity: ringOpacity, transform: [{ scale: ringScale }] }]} />
        <Animated.View style={[s.logoShadow, { opacity: pop, transform: [{ scale: logoScale }] }]}>
          <View style={s.logoClip}>
            <Image source={require('./assets/awitify-icon.png')} style={s.logo} resizeMode="cover" />
          </View>
        </Animated.View>
      </View>

      <Animated.View style={[s.copy, { opacity: copy, transform: [{ translateY: copyShift }] }]}>
        <Text style={s.word}>
          awit<Text style={s.wordAccent}>ify</Text>
        </Text>
        <Text style={s.tagline}>YOUR VOICE. YOUR STAGE.</Text>
      </Animated.View>

      <View style={s.bottom}>
        <Text style={s.percent}>{shown}%</Text>
        <View style={s.track}>
          <View style={[s.fill, { width: `${shown}%` }]} />
        </View>
        <Text style={[s.status, failed && s.statusBad]}>{status}</Text>
      </View>
    </Animated.View>
  );
}

const s = StyleSheet.create({
  overlay: { position: 'absolute', top: 0, left: 0, right: 0, bottom: 0, zIndex: 999, elevation: 999, alignItems: 'center', justifyContent: 'center', paddingBottom: 60, backgroundColor: '#0d0b11' },
  hero: { width: 124, height: 124, alignItems: 'center', justifyContent: 'center' },
  glow: { position: 'absolute', backgroundColor: 'rgba(220,10,45,0.035)' },
  ring: { position: 'absolute', width: 124, height: 124, borderRadius: 62, borderWidth: 2, borderColor: '#ff4d6a' },
  logoShadow: { width: 124, height: 124, borderRadius: 30, backgroundColor: '#dc0a2d', shadowColor: '#dc0a2d', shadowOpacity: 0.65, shadowRadius: 28, shadowOffset: { width: 0, height: 14 }, elevation: 18 },
  logoClip: { flex: 1, borderRadius: 30, overflow: 'hidden' },
  logo: { width: '100%', height: '100%' },
  copy: { alignItems: 'center', marginTop: 40 },
  word: { color: '#FFFFFF', fontSize: 46, fontWeight: '900', letterSpacing: -1.6 },
  wordAccent: { color: '#ff4d6a' },
  tagline: { marginTop: 8, color: '#9a9aa6', fontSize: 11, fontWeight: '800', letterSpacing: 3.4 },
  bottom: { position: 'absolute', bottom: 56, width: 260, alignItems: 'center' },
  percent: { color: '#FFFFFF', fontSize: 30, fontWeight: '900', letterSpacing: -0.5, fontVariant: ['tabular-nums'] },
  track: { width: 220, height: 4, marginTop: 10, borderRadius: 2, overflow: 'hidden', backgroundColor: 'rgba(255,255,255,0.12)' },
  fill: { height: 4, borderRadius: 2, backgroundColor: '#ff4d6a' },
  status: { marginTop: 10, color: '#9a9aa6', fontSize: 12, fontWeight: '600', textAlign: 'center' },
  statusBad: { color: '#ff9aa8' },
});