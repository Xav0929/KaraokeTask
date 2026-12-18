import { StatusBar } from 'expo-status-bar';
import * as SecureStore from 'expo-secure-store';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  SafeAreaView,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { WebView, type WebViewMessageEvent } from 'react-native-webview';

const API_BASE_URL = (process.env.EXPO_PUBLIC_API_URL ?? 'http://localhost:8000/api').replace(/\/$/, '');
const TOKEN_KEY = 'singalong.api-token';

export const THEME = {
  bg: {
    main: '#100F13',
    header: '#151319',
    surface: '#1D1921',
    elevated: '#27212B',
    input: '#141118',
    overlay: 'rgba(16, 15, 19, 0.45)',
  },
  brand: {
    primary: '#C6283D',
    accent: '#E5485B',
    hover: '#FF7180',
    soft: '#3A1D27',
    softHover: '#4A2230',
    border: 'rgba(229, 72, 91, 0.45)',
    glow: 'rgba(198, 40, 61, 0.26)',
  },
  text: {
    primary: '#F3EFF4',
    secondary: '#B5AEBB',
    muted: '#92909A',
    onBrand: '#FFFFFF',
  },
  border: {
    subtle: '#28232D',
    default: '#332C39',
    strong: '#463C4F',
  },
  focus: {
    ring: '#FF7180',
    shadow: 'rgba(229, 72, 91, 0.24)',
  },
  status: {
    success: '#64C99B',
    successBg: '#17251E',
    successBorder: '#335342',
    successText: '#A6E6BF',
    warning: '#F0D295',
    warningBg: '#302719',
    warningBorder: '#5C4928',
    error: '#E2788D',
    errorBg: '#2B1B20',
    errorBorder: '#673943',
    errorText: '#F4B2BD',
    danger: '#E5484D',
    dangerHover: '#F0585D',
    dangerText: '#FF7A7A',
  },
} as const;

type ThemeShape = { [K in keyof typeof THEME]: { [P in keyof (typeof THEME)[K]]: string } };

export const LIGHT_THEME: ThemeShape = {
  bg: { main: '#F6F3F7', header: '#FFFFFF', surface: '#FFFFFF', elevated: '#FFFFFF', input: '#F3EFF5', overlay: 'rgba(40, 30, 50, 0.35)' },
  brand: { primary: '#C6283D', accent: '#D8334A', hover: '#A81E32', soft: '#FDE8EC', softHover: '#FBD5DC', border: 'rgba(198, 40, 61, 0.45)', glow: 'rgba(198, 40, 61, 0.18)' },
  text: { primary: '#1D1921', secondary: '#5B5463', muted: '#7B7484', onBrand: '#FFFFFF' },
  border: { subtle: '#E6DFEA', default: '#D9D0DF', strong: '#C4B8CC' },
  focus: { ring: '#C6283D', shadow: 'rgba(198, 40, 61, 0.2)' },
  status: {
    success: '#1E8A5A', successBg: '#E6F5ED', successBorder: '#B4DFC7', successText: '#17663F',
    warning: '#9A6B00', warningBg: '#FFF4D6', warningBorder: '#ECD391',
    error: '#C0334F', errorBg: '#FDEAEE', errorBorder: '#F1B9C3', errorText: '#9B2339',
    danger: '#D63A3F', dangerHover: '#C42D32', dangerText: '#C42D32',
  },
};

type User = { id: number; name: string; email: string; role: string };
type Category = { id: number; name: string; slug: string };
type LyricCue = { time_ms: number; text: string };
type Song = {
  id: number;
  title: string;
  artist: string;
  language: string;
  duration_seconds: number | null;
  category?: Category | null;
  playback: { provider: 'youtube' | 'licensed_url' | null; embed_url: string | null; media_url: string | null };
  license?: { name: string | null; url: string | null; lyrics_source_url: string | null };
  lyric_cues: LyricCue[];
};
type Playlist = { id: number; name: string; songs_count?: number };
type QueueEntry = { id: number; position: number; song: Song };
type Activity = { played_at: string; song: Song };
type ApiEnvelope<T> = { data: T };

class ApiRequestError extends Error {
  constructor(message: string, readonly status: number) {
    super(message);
  }
}

async function apiRequest<T>(
  path: string,
  token?: string | null,
  method = 'GET',
  body?: Record<string, unknown>,
): Promise<T> {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    method,
    headers: {
      Accept: 'application/json',
      ...(body ? { 'Content-Type': 'application/json' } : {}),
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    ...(body ? { body: JSON.stringify(body) } : {}),
  });
  const payload = await response.json().catch(() => ({}));
  if (!response.ok) {
    const firstError = Object.values(payload.errors ?? {}).flat()[0];
    const message = typeof firstError === 'string' ? firstError : payload.message ?? `Request failed (${response.status}).`;
    throw new ApiRequestError(message, response.status);
  }
  return payload as T;
}

function playerDocument(song: Song): string {
  const videoId = song.playback.provider === 'youtube'
    ? song.playback.embed_url?.split('/').pop()?.split('?')[0] ?? ''
    : '';
  const mediaUrl = song.playback.media_url ?? '';
  const source = song.playback.provider === 'youtube' ? JSON.stringify(videoId) : JSON.stringify(mediaUrl);
  const element = song.playback.provider === 'youtube'
    ? `<div id="player"></div>`
    : `<audio id="audio" controls preload="metadata" src=${source}></audio>`;
  const script = song.playback.provider === 'youtube'
    ? `
      let ytPlayer;
      function onYouTubeIframeAPIReady() {
        ytPlayer = new YT.Player('player', {
          videoId: ${source},
          playerVars: { playsinline: 1, rel: 0 },
          events: {
            onStateChange: event => {
              const isPlaying = event.data === YT.PlayerState.PLAYING;
              window.ReactNativeWebView.postMessage(JSON.stringify({ type: 'state', playing: isPlaying }));
              if (isPlaying) {
                if (window.singalongTimer) clearInterval(window.singalongTimer);
                window.singalongTimer = setInterval(() => {
                  window.ReactNativeWebView.postMessage(JSON.stringify({ type: 'time', seconds: ytPlayer.getCurrentTime() }));
                }, 300);
              } else if (window.singalongTimer) {
                clearInterval(window.singalongTimer);
                window.singalongTimer = null;
              }
            }
          }
        });
      }`
    : `
      const audio = document.getElementById('audio');
      audio.addEventListener('play', () => window.ReactNativeWebView.postMessage(JSON.stringify({ type: 'state', playing: true })));
      audio.addEventListener('pause', () => window.ReactNativeWebView.postMessage(JSON.stringify({ type: 'state', playing: false })));
      audio.addEventListener('timeupdate', () => window.ReactNativeWebView.postMessage(JSON.stringify({ type: 'time', seconds: audio.currentTime })));`;

  return `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1"><style>
    :root{color-scheme:dark}*{box-sizing:border-box}html,body,#player{width:100%;height:100%;margin:0;background:${THEME.bg.main};color:${THEME.text.primary}}
    iframe{width:100%;height:100%;border:0}audio{width:100%;margin-top:76px;accent-color:${THEME.brand.accent}}
  </style></head><body>${element}<script>${script}</script>
  ${song.playback.provider === 'youtube' ? '<script src="https://www.youtube.com/iframe_api"></script>' : ''}
  </body></html>`;
}

function formatDuration(seconds?: number | null): string {
  if (!seconds) return '—';
  return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

export default function App() {
  const [token, setToken] = useState<string | null>(null);
  const [user, setUser] = useState<User | null>(null);
  const [songs, setSongs] = useState<Song[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [favoriteSongs, setFavoriteSongs] = useState<Song[]>([]);
  const [playlists, setPlaylists] = useState<Playlist[]>([]);
  const [queue, setQueue] = useState<QueueEntry[]>([]);
  const [recent, setRecent] = useState<Activity[]>([]);
  const [recommendations, setRecommendations] = useState<Song[]>([]);
  const [playlistSongs, setPlaylistSongs] = useState<Song[]>([]);
  const [selectedPlaylistId, setSelectedPlaylistId] = useState<number | null>(null);
  const [selectedSong, setSelectedSong] = useState<Song | null>(null);
  const [activeTab, setActiveTab] = useState('Discover');
  const [query, setQuery] = useState('');
  const [categorySlug, setCategorySlug] = useState('');
  const [authMode, setAuthMode] = useState<'login' | 'register' | null>(null);
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [name, setName] = useState('');
  const [newPlaylistName, setNewPlaylistName] = useState('');
  const [profileName, setProfileName] = useState('');
  const [profileEmail, setProfileEmail] = useState('');
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [elapsedSeconds, setElapsedSeconds] = useState(0);
  const [isPlaying, setIsPlaying] = useState(false);
  const playerRef = useRef<WebView<{}>>(null);
  const recordedSongId = useRef<number | null>(null);

  const refresh = useCallback(async (activeToken = token) => {
    const [songResult, categoryResult] = await Promise.all([
      apiRequest<ApiEnvelope<Song[]>>('/songs?per_page=50', activeToken),
      apiRequest<ApiEnvelope<Category[]>>('/categories', activeToken),
    ]);
    setSongs(songResult.data);
    setCategories(categoryResult.data);

    if (!activeToken) return;

    const [favoritesResult, playlistsResult, queueResult, recentResult, recommendationResult] = await Promise.all([
      apiRequest<ApiEnvelope<Song[]>>('/favorites', activeToken),
      apiRequest<ApiEnvelope<Playlist[]>>('/playlists', activeToken),
      apiRequest<ApiEnvelope<QueueEntry[]>>('/queue', activeToken),
      apiRequest<ApiEnvelope<Activity[]>>('/activities/recent', activeToken),
      apiRequest<ApiEnvelope<Song[]>>('/recommendations', activeToken),
    ]);
    setFavoriteSongs(favoritesResult.data);
    setPlaylists(playlistsResult.data);
    setQueue(queueResult.data);
    setRecent(recentResult.data);
    setRecommendations(recommendationResult.data);
    if (!selectedPlaylistId && playlistsResult.data.length) {
      setSelectedPlaylistId(playlistsResult.data[0].id);
    } else if (selectedPlaylistId) {
      const selectedPlaylist = playlistsResult.data.find((item) => item.id === selectedPlaylistId);
      if (selectedPlaylist) {
        const result = await apiRequest<ApiEnvelope<Song[]>>(`/playlists/${selectedPlaylist.id}`, activeToken);
        setPlaylistSongs(result.data);
      } else {
        setSelectedPlaylistId(playlistsResult.data[0]?.id ?? null);
        setPlaylistSongs([]);
      }
    }
  }, [selectedPlaylistId, token]);

  const refreshRef = useRef(refresh);
  refreshRef.current = refresh;

  useEffect(() => {
    let active = true;
    async function initialize() {
      let savedToken: string | null = null;
      try {
        savedToken = await SecureStore.getItemAsync(TOKEN_KEY);
        if (savedToken) {
          const result = await apiRequest<{ user: User }>('/auth/me', savedToken);
          if (!active) return;
          setToken(savedToken);
          setUser(result.user);
          setProfileName(result.user.name);
          setProfileEmail(result.user.email);
          await refreshRef.current(savedToken);
        } else {
          await refreshRef.current(null);
        }
      } catch (requestError) {
        if (active) {
          if (requestError instanceof ApiRequestError && (requestError.status === 401 || requestError.status === 403)) {
            await SecureStore.deleteItemAsync(TOKEN_KEY);
          }
          setError(requestError instanceof Error ? requestError.message : 'Could not connect to the karaoke service.');
        }
      } finally {
        if (active) setLoading(false);
      }
    }
    initialize();
    return () => { active = false; };
  }, []);

  useEffect(() => {
    setPlaylistSongs([]);
    if (!token || !selectedPlaylistId) return;
    let active = true;
    apiRequest<ApiEnvelope<Song[]>>(`/playlists/${selectedPlaylistId}`, token)
      .then((result) => { if (active) setPlaylistSongs(result.data); })
      .catch((requestError) => { if (active) setError(requestError instanceof Error ? requestError.message : 'Could not load playlist.'); });
    return () => { active = false; };
  }, [selectedPlaylistId, token]);

  const visibleSongs = useMemo(() => {
    const source = activeTab === 'Favorites' ? favoriteSongs
      : activeTab === 'Recently played' ? recent.map((item) => item.song)
        : activeTab === 'For you' ? recommendations
          : activeTab === 'Playlists' ? playlistSongs
            : songs;
    const normalizedQuery = query.trim().toLowerCase();
    return source.filter((song) => {
      const matchesSearch = !normalizedQuery || `${song.title} ${song.artist} ${song.language}`.toLowerCase().includes(normalizedQuery);
      const matchesCategory = !categorySlug || song.category?.slug === categorySlug;
      return matchesSearch && matchesCategory;
    });
  }, [activeTab, categorySlug, favoriteSongs, playlistSongs, query, recent, recommendations, songs]);

  async function submitAuth() {
    setError('');
    setBusy(true);
    try {
      const path = authMode === 'register' ? '/auth/register' : '/auth/login';
      const body = authMode === 'register'
        ? { name, email, password, password_confirmation: passwordConfirmation, device_name: 'Singalong mobile' }
        : { email, password, device_name: 'Singalong mobile' };
      const result = await apiRequest<{ user: User; token: string }>(path, null, 'POST', body);
      await SecureStore.setItemAsync(TOKEN_KEY, result.token);
      setToken(result.token);
      setUser(result.user);
      setProfileName(result.user.name);
      setProfileEmail(result.user.email);
      setAuthMode(null);
      setPassword('');
      setPasswordConfirmation('');
      await refresh(result.token);
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : 'Sign in failed.');
    } finally {
      setBusy(false);
    }
  }

  async function signOut() {
    try {
      if (token) await apiRequest('/auth/logout', token, 'DELETE');
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : 'Could not sign out.');
      return;
    }
    await SecureStore.deleteItemAsync(TOKEN_KEY);
    setToken(null);
    setUser(null);
    setFavoriteSongs([]);
    setPlaylists([]);
    setQueue([]);
    setRecent([]);
    setActiveTab('Discover');
  }

  async function runAction(action: () => Promise<unknown>, successMessage?: string) {
    if (!token) {
      setAuthMode('login');
      return;
    }
    setError('');
    setBusy(true);
    try {
      await action();
      await refresh();
      if (successMessage) Alert.alert('Done', successMessage);
    } catch (requestError) {
      setError(requestError instanceof Error ? requestError.message : 'The request could not be completed.');
    } finally {
      setBusy(false);
    }
  }

  async function toggleFavorite(song: Song) {
    const alreadyFavorite = favoriteSongs.some((item) => item.id === song.id);
    await runAction(
      () => apiRequest(`/favorites/${song.id}`, token, alreadyFavorite ? 'DELETE' : 'POST'),
      alreadyFavorite ? 'Removed from favorites.' : 'Added to favorites.',
    );
  }

  async function addToQueue(song: Song) {
    await runAction(() => apiRequest('/queue', token, 'POST', { song_id: song.id }), 'Added to your queue.');
  }

  async function createPlaylist() {
    if (!newPlaylistName.trim()) return;
    await runAction(() => apiRequest('/playlists', token, 'POST', { name: newPlaylistName.trim() }));
    setNewPlaylistName('');
    setActiveTab('Playlists');
  }

  async function addToSelectedPlaylist(song: Song) {
    if (!selectedPlaylistId) {
      setActiveTab('Playlists');
      return;
    }
    await runAction(
      () => apiRequest(`/playlists/${selectedPlaylistId}/songs`, token, 'POST', { song_id: song.id }),
      'Added to playlist.',
    );
  }

  async function removeQueueItem(item: QueueEntry) {
    await runAction(() => apiRequest(`/queue/${item.id}`, token, 'DELETE'));
  }

  async function moveQueueItem(index: number, direction: -1 | 1) {
    const next = [...queue];
    const target = index + direction;
    if (target < 0 || target >= next.length) return;
    [next[index], next[target]] = [next[target], next[index]];
    await runAction(() => apiRequest('/queue', token, 'PUT', { item_ids: next.map((item) => item.id) }));
  }

  async function updateProfile() {
    if (!token) return;
    await runAction(() => apiRequest('/auth/profile', token, 'PATCH', {
      name: profileName,
      email: profileEmail,
      ...(newPassword ? { current_password: currentPassword, password: newPassword, password_confirmation: newPassword } : {}),
    }));
    setCurrentPassword('');
    setNewPassword('');
  }

  function onPlayerMessage(event: WebViewMessageEvent) {
    try {
      const message = JSON.parse(event.nativeEvent.data) as { type?: string; seconds?: number; playing?: boolean };
      if (message.type === 'time' && typeof message.seconds === 'number') setElapsedSeconds(message.seconds);
      if (message.type === 'state' && typeof message.playing === 'boolean') {
        setIsPlaying(message.playing);
        if (message.playing && token && selectedSong && recordedSongId.current !== selectedSong.id) {
          recordedSongId.current = selectedSong.id;
          apiRequest('/activities', token, 'POST', { song_id: selectedSong.id })
            .then(() => refresh())
            .catch((requestError) => setError(requestError instanceof Error ? requestError.message : 'Playback activity could not be saved.'));
        }
      }
    } catch {
      setError('The player returned an unreadable status update.');
    }
  }

  function openSong(song: Song) {
    setElapsedSeconds(0);
    setIsPlaying(false);
    recordedSongId.current = null;
    setSelectedSong(song);
  }

  const playbackHtml = useMemo(() => selectedSong ? playerDocument(selectedSong) : '', [selectedSong]);
  const cueIndex = selectedSong?.lyric_cues.reduce((foundIndex, cue, index) =>
    cue.time_ms <= elapsedSeconds * 1000 ? index : foundIndex, -1) ?? -1;

  if (loading) {
    return <SafeAreaView style={styles.center}><ActivityIndicator color={THEME.brand.accent} size="large" /><Text style={styles.muted}>Connecting to Awitify…</Text></SafeAreaView>;
  }

  if (selectedSong) {
    return (
      <SafeAreaView style={styles.screen}>
        <StatusBar style="light" />
        <ScrollView contentContainerStyle={styles.playerScreen}>
          <Pressable onPress={() => setSelectedSong(null)} style={styles.backButton}><Text style={styles.backText}>‹  Back to library</Text></Pressable>
          <Text style={styles.kicker}>{selectedSong.category?.name ?? 'KARAOKE'} · {selectedSong.language}</Text>
          <Text style={styles.playerTitle}>{selectedSong.title}</Text>
          <Text style={styles.subtitle}>{selectedSong.artist}</Text>
          <View style={styles.playerFrame}>
            {selectedSong.playback.provider
              ? <WebView<{}>
                  key={selectedSong.id}
                  ref={playerRef}
                  source={{ html: playbackHtml, baseUrl: 'https://localhost' }}
                  onMessage={onPlayerMessage}
                  javaScriptEnabled
                  allowsInlineMediaPlayback
                  mediaPlaybackRequiresUserAction
                  originWhitelist={['*']}
                  style={styles.webView}
                />
              : <Text style={styles.emptyText}>A licensed playback reference has not been added for this song.</Text>}
          </View>
          <View style={styles.lyricPanel}>
            <Text style={styles.sectionTitle}>Synchronized lyrics</Text>
            {selectedSong.lyric_cues.length
              ? selectedSong.lyric_cues.map((cue, index) => (
                  <Text key={`${cue.time_ms}-${index}`} style={[styles.lyricLine, index === cueIndex && styles.lyricLineActive]}>{cue.text}</Text>
                ))
              : <Text style={styles.muted}>No lyric cues are available for this track.</Text>}
          </View>
          <Text style={styles.licenseText}>
            {selectedSong.license?.name ? `Rights: ${selectedSong.license.name}` : 'Rights information unavailable'}
          </Text>
          {error ? <Text style={styles.errorText}>{error}</Text> : null}
        </ScrollView>
      </SafeAreaView>
    );
  }

  if (authMode) {
    return (
      <SafeAreaView style={styles.screen}>
        <StatusBar style="light" />
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={styles.authWrap}>
          <Pressable onPress={() => { setAuthMode(null); setError(''); }}><Text style={styles.backText}>‹  Back to songs</Text></Pressable>
          <View style={styles.authCard}>
            <Text style={styles.kicker}>{authMode === 'register' ? 'MAKE IT YOURS' : 'WELCOME BACK'}</Text>
            <Text style={styles.sectionTitle}>{authMode === 'register' ? 'Create your account' : 'Sign in'}</Text>
            <Text style={styles.muted}>Your playlists and favorites sync with the Laravel service.</Text>
            {authMode === 'register' ? <TextInput value={name} onChangeText={setName} placeholder="Your name" placeholderTextColor={THEME.text.muted} style={styles.input} autoComplete="name" /> : null}
            <TextInput value={email} onChangeText={setEmail} placeholder="Email address" placeholderTextColor={THEME.text.muted} style={styles.input} keyboardType="email-address" autoCapitalize="none" autoComplete="email" />
            <TextInput value={password} onChangeText={setPassword} placeholder="Password (8+ characters)" placeholderTextColor={THEME.text.muted} style={styles.input} secureTextEntry autoComplete={authMode === 'register' ? 'new-password' : 'current-password'} />
            {authMode === 'register' ? <TextInput value={passwordConfirmation} onChangeText={setPasswordConfirmation} placeholder="Confirm password" placeholderTextColor={THEME.text.muted} style={styles.input} secureTextEntry autoComplete="new-password" /> : null}
            {error ? <Text style={styles.errorText}>{error}</Text> : null}
            <Pressable disabled={busy} onPress={submitAuth} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed, busy && styles.disabled]}><Text style={styles.primaryButtonText}>{busy ? 'Please wait…' : authMode === 'register' ? 'Create account' : 'Sign in'}</Text></Pressable>
            <Pressable onPress={() => { setAuthMode(authMode === 'login' ? 'register' : 'login'); setError(''); }}>
              <Text style={styles.switchAuth}>{authMode === 'login' ? 'New here? Create an account' : 'Already have an account? Sign in'}</Text>
            </Pressable>
          </View>
        </KeyboardAvoidingView>
      </SafeAreaView>
    );
  }

  const displaySongs = activeTab === 'Queue' ? [] : visibleSongs;

  return (
    <SafeAreaView style={styles.screen}>
      <StatusBar style="light" />
      <ScrollView contentContainerStyle={styles.page} keyboardShouldPersistTaps="handled">
        <View style={styles.topRow}>
          <View><Text style={styles.brand}>awit<Text style={styles.brandDot}>ify</Text></Text><Text style={styles.brandCaption}>YOUR VOICE. YOUR STAGE.</Text></View>
          {user
            ? <Pressable style={({ pressed }) => [styles.profileButton, pressed && styles.pressedSoft]} onPress={() => setActiveTab('Account')}><Text style={styles.profileInitial}>{user.name.slice(0, 1).toUpperCase()}</Text><Text style={styles.profileText}>{user.name.split(' ')[0]}</Text></Pressable>
            : <Pressable style={({ pressed }) => [styles.signInButton, pressed && styles.pressedSoft]} onPress={() => setAuthMode('login')}><Text style={styles.signInText}>Sign in</Text></Pressable>}
        </View>
        <View style={styles.hero}>
          <Text style={styles.kicker}>YOUR STAGE IS READY</Text>
          <Text style={styles.heroTitle}>Find your{'\n'}next song.</Text>
          <Text style={styles.heroCopy}>A shared catalog, wherever the night takes you.</Text>
          <TextInput value={query} onChangeText={setQuery} placeholder="Search songs or artists" placeholderTextColor={THEME.text.muted} style={styles.searchInput} returnKeyType="search" />
        </View>

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.tabs}>
          {['Discover', 'For you', 'Favorites', 'Recently played', 'Playlists', 'Queue'].map((tab) => (
            <Pressable key={tab} onPress={() => setActiveTab(tab)} style={({ pressed }) => [styles.tab, activeTab === tab && styles.tabActive, pressed && styles.pressedSoft]}>
              <Text style={[styles.tabText, activeTab === tab && styles.tabTextActive]}>{tab}</Text>
            </Pressable>
          ))}
        </ScrollView>

        {activeTab === 'Playlists' && user ? (
          <View style={styles.playlistBar}>
            <View style={styles.playlistSelector}>
              {playlists.map((playlist) => (
                <Pressable key={playlist.id} onPress={() => setSelectedPlaylistId(playlist.id)} style={({ pressed }) => [styles.chip, selectedPlaylistId === playlist.id && styles.chipActive, pressed && styles.pressedSoft]}>
                  <Text style={[styles.chipText, selectedPlaylistId === playlist.id && styles.chipTextActive]}>{playlist.name}</Text>
                </Pressable>
              ))}
            </View>
            <View style={styles.createPlaylistRow}>
              <TextInput value={newPlaylistName} onChangeText={setNewPlaylistName} placeholder="New playlist name" placeholderTextColor={THEME.text.muted} style={[styles.input, styles.flexInput]} maxLength={80} />
              <Pressable onPress={createPlaylist} style={({ pressed }) => [styles.smallButton, pressed && styles.primaryButtonPressed]}><Text style={styles.smallButtonText}>Create</Text></Pressable>
            </View>
          </View>
        ) : null}

        {activeTab === 'Account' && user ? (
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Account settings</Text>
            <TextInput value={profileName} onChangeText={setProfileName} placeholder="Name" placeholderTextColor={THEME.text.muted} style={styles.input} />
            <TextInput value={profileEmail} onChangeText={setProfileEmail} placeholder="Email" placeholderTextColor={THEME.text.muted} style={styles.input} keyboardType="email-address" autoCapitalize="none" />
            <TextInput value={currentPassword} onChangeText={setCurrentPassword} placeholder="Current password (for password change)" placeholderTextColor={THEME.text.muted} style={styles.input} secureTextEntry />
            <TextInput value={newPassword} onChangeText={setNewPassword} placeholder="New password (optional)" placeholderTextColor={THEME.text.muted} style={styles.input} secureTextEntry />
            <Pressable onPress={updateProfile} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed]}><Text style={styles.primaryButtonText}>Save profile</Text></Pressable>
            <Pressable onPress={signOut} style={styles.secondaryButton}><Text style={styles.secondaryText}>Sign out</Text></Pressable>
          </View>
        ) : null}

        {activeTab === 'Queue' && user ? (
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Your queue <Text style={styles.queueCount}>{queue.length}</Text></Text>
            {queue.length ? queue.map((item, index) => (
              <View key={item.id} style={styles.queueItem}>
                <Text style={[styles.queueNumber, index === 0 && styles.queueNumberActive]}>{String(index + 1).padStart(2, '0')}</Text>
                <Pressable style={styles.queueSong} onPress={() => openSong(item.song)}><Text style={styles.songTitle}>{item.song.title}</Text><Text style={styles.songArtist}>{item.song.artist}</Text></Pressable>
                <View style={styles.queueButtons}>
                  <Pressable disabled={index === 0} onPress={() => moveQueueItem(index, -1)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft, index === 0 && styles.disabled]}><Text style={styles.miniText}>↑</Text></Pressable>
                  <Pressable disabled={index === queue.length - 1} onPress={() => moveQueueItem(index, 1)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft, index === queue.length - 1 && styles.disabled]}><Text style={styles.miniText}>↓</Text></Pressable>
                  <Pressable onPress={() => removeQueueItem(item)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}><Text style={styles.removeText}>×</Text></Pressable>
                </View>
              </View>
            )) : <Text style={styles.muted}>Your queue is clear. Add tracks from Discover.</Text>}
          </View>
        ) : null}

        {activeTab !== 'Account' ? (
          <View style={styles.section}>
            <View style={styles.sectionHeading}>
              <View><Text style={styles.kicker}>{activeTab === 'For you' ? 'PICKS FOR YOUR NEXT MIC DROP' : 'SING YOUR FAVORITES'}</Text><Text style={styles.sectionTitle}>{activeTab === 'Discover' ? 'Browse songs' : activeTab}</Text></View>
              <Text style={styles.countText}>{displaySongs.length} tracks</Text>
            </View>
            {activeTab === 'Discover' ? (
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chips}>
                <Pressable onPress={() => setCategorySlug('')} style={({ pressed }) => [styles.chip, !categorySlug && styles.chipActive, pressed && styles.pressedSoft]}><Text style={[styles.chipText, !categorySlug && styles.chipTextActive]}>All</Text></Pressable>
                {categories.map((category) => <Pressable key={category.id} onPress={() => setCategorySlug(category.slug)} style={({ pressed }) => [styles.chip, categorySlug === category.slug && styles.chipActive, pressed && styles.pressedSoft]}><Text style={[styles.chipText, categorySlug === category.slug && styles.chipTextActive]}>{category.name}</Text></Pressable>)}
              </ScrollView>
            ) : null}
            {error ? <Text style={styles.errorText}>{error}</Text> : null}
            {displaySongs.length ? displaySongs.map((song) => {
              const isFavorite = favoriteSongs.some((item) => item.id === song.id);
              return (
                <View key={song.id} style={styles.songCard}>
                  <Pressable style={styles.songCover} onPress={() => openSong(song)}><Text style={styles.coverGlyph}>♫</Text></Pressable>
                  <Pressable style={styles.songInfo} onPress={() => openSong(song)}>
                    <Text numberOfLines={1} style={styles.songTitle}>{song.title}</Text>
                    <Text numberOfLines={1} style={styles.songArtist}>{song.artist}</Text>
                    <Text style={styles.songMeta}>{song.category?.name ?? 'Song'} · {song.language} · {formatDuration(song.duration_seconds)}</Text>
                  </Pressable>
                  <View style={styles.songActions}>
                    <Pressable onPress={() => toggleFavorite(song)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}><Text style={isFavorite ? styles.favoriteText : styles.miniText}>{isFavorite ? '♥' : '♡'}</Text></Pressable>
                    <Pressable onPress={() => addToQueue(song)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}><Text style={styles.miniText}>＋</Text></Pressable>
                    {activeTab === 'Playlists' ? <Pressable onPress={() => addToSelectedPlaylist(song)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}><Text style={styles.miniText}>▤</Text></Pressable> : null}
                  </View>
                </View>
              );
            }) : activeTab !== 'Queue' && activeTab !== 'Account' ? (
              <View style={styles.emptyPanel}><Text style={styles.emptyText}>{activeTab === 'Discover' ? 'No catalog tracks yet. Ask an administrator to add rights-verified songs.' : 'Nothing here yet. Browse the catalog to get started.'}</Text></View>
            ) : null}
          </View>
        ) : null}
        <Text style={styles.footerText}>The web and mobile apps use the same Laravel API and PostgreSQL data.</Text>
      </ScrollView>
      {busy ? <View style={styles.busyOverlay}><ActivityIndicator color={THEME.text.onBrand} /></View> : null}
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  screen: { flex: 1, backgroundColor: THEME.bg.main },
  page: { width: '100%', maxWidth: 850, alignSelf: 'center', paddingHorizontal: 18, paddingTop: 16, paddingBottom: 48 },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 12, backgroundColor: THEME.bg.main },
  topRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginBottom: 18 },
  brand: { color: THEME.text.onBrand, fontSize: 24, fontWeight: '900', letterSpacing: -1.2 },
  brandDot: { color: THEME.brand.accent },
  brandCaption: { marginTop: 2, color: THEME.text.muted, fontSize: 8, fontWeight: '800', letterSpacing: 1.8 },
  signInButton: { paddingHorizontal: 14, paddingVertical: 9, borderRadius: 10, borderWidth: 1, borderColor: THEME.border.strong },
  signInText: { color: THEME.text.primary, fontSize: 12, fontWeight: '800' },
  profileButton: { flexDirection: 'row', alignItems: 'center', gap: 8, padding: 5, paddingRight: 11, borderRadius: 999, backgroundColor: THEME.bg.elevated },
  profileInitial: { width: 28, height: 28, overflow: 'hidden', textAlign: 'center', textAlignVertical: 'center', borderRadius: 14, backgroundColor: THEME.brand.primary, color: THEME.text.onBrand, fontWeight: '800' },
  profileText: { color: THEME.text.primary, fontSize: 11, fontWeight: '700' },
  hero: { overflow: 'hidden', padding: 23, borderRadius: 23, backgroundColor: THEME.brand.soft, borderWidth: 1, borderColor: THEME.brand.border },
  kicker: { color: THEME.brand.hover, fontSize: 9, fontWeight: '900', letterSpacing: 1.5 },
  heroTitle: { marginTop: 9, color: THEME.text.primary, fontSize: 37, fontWeight: '900', letterSpacing: -1.5, lineHeight: 40 },
  heroCopy: { marginTop: 8, color: THEME.text.secondary, fontSize: 12 },
  searchInput: { height: 43, marginTop: 18, paddingHorizontal: 13, borderRadius: 11, backgroundColor: THEME.bg.input, borderWidth: 1, borderColor: THEME.border.default, color: THEME.text.primary, fontSize: 12 },
  tabs: { gap: 8, paddingVertical: 18 },
  tab: { paddingVertical: 9, paddingHorizontal: 12, borderRadius: 20, backgroundColor: THEME.bg.surface, borderWidth: 1, borderColor: THEME.border.default },
  tabActive: { backgroundColor: THEME.brand.soft, borderColor: THEME.brand.border },
  tabText: { color: THEME.text.secondary, fontSize: 10, fontWeight: '700' },
  tabTextActive: { color: THEME.brand.hover },
  pressedSoft: { backgroundColor: THEME.brand.softHover, borderColor: THEME.brand.accent },
  section: { marginTop: 3 },
  sectionHeading: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-end', marginBottom: 12 },
  sectionTitle: { marginTop: 4, color: THEME.text.primary, fontSize: 20, fontWeight: '800', letterSpacing: -.5 },
  countText: { color: THEME.text.muted, fontSize: 10 },
  chips: { gap: 7, paddingBottom: 13 },
  chip: { paddingVertical: 7, paddingHorizontal: 10, borderRadius: 20, borderWidth: 1, borderColor: THEME.border.default, backgroundColor: THEME.bg.surface },
  chipActive: { borderColor: THEME.brand.border, backgroundColor: THEME.brand.soft },
  chipText: { color: THEME.text.secondary, fontSize: 9, fontWeight: '700' },
  chipTextActive: { color: THEME.brand.hover },
  songCard: { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 8, padding: 10, borderRadius: 14, backgroundColor: THEME.bg.surface, borderWidth: 1, borderColor: THEME.border.subtle },
  songCover: { width: 43, height: 43, alignItems: 'center', justifyContent: 'center', borderRadius: 12, backgroundColor: THEME.brand.soft },
  coverGlyph: { color: THEME.brand.hover, fontSize: 23, fontWeight: '700' },
  songInfo: { flex: 1, minWidth: 0 },
  songTitle: { color: THEME.text.primary, fontSize: 12, fontWeight: '800' },
  songArtist: { marginTop: 3, color: THEME.text.secondary, fontSize: 10 },
  songMeta: { marginTop: 5, color: THEME.text.muted, fontSize: 8 },
  songActions: { flexDirection: 'row', gap: 1 },
  miniButton: { minWidth: 29, height: 31, alignItems: 'center', justifyContent: 'center', borderRadius: 8, backgroundColor: THEME.bg.elevated },
  miniText: { color: THEME.text.secondary, fontSize: 15, fontWeight: '700' },
  favoriteText: { color: THEME.brand.accent, fontSize: 14, fontWeight: '800' },
  removeText: { color: THEME.status.dangerText, fontSize: 14, fontWeight: '800' },
  emptyPanel: { padding: 18, borderRadius: 13, borderWidth: 1, borderStyle: 'dashed', borderColor: THEME.border.strong },
  emptyText: { color: THEME.text.secondary, textAlign: 'center', fontSize: 11, lineHeight: 18 },
  muted: { marginTop: 6, color: THEME.text.secondary, fontSize: 11, lineHeight: 17 },
  errorText: { marginVertical: 9, color: THEME.status.errorText, fontSize: 11, lineHeight: 17 },
  footerText: { marginTop: 30, color: THEME.text.muted, textAlign: 'center', fontSize: 9, lineHeight: 15 },
  playlistBar: { marginBottom: 14 },
  playlistSelector: { flexDirection: 'row', flexWrap: 'wrap', gap: 7 },
  createPlaylistRow: { flexDirection: 'row', gap: 8, marginTop: 10 },
  input: { minHeight: 43, marginTop: 12, paddingHorizontal: 12, borderRadius: 10, borderWidth: 1, borderColor: THEME.border.default, backgroundColor: THEME.bg.input, color: THEME.text.primary, fontSize: 12 },
  flexInput: { flex: 1, marginTop: 0 },
  smallButton: { justifyContent: 'center', paddingHorizontal: 12, borderRadius: 10, backgroundColor: THEME.brand.primary },
  smallButtonText: { color: THEME.text.onBrand, fontSize: 10, fontWeight: '800' },
  queueCount: { color: THEME.brand.hover, fontSize: 12, fontWeight: '800' },
  queueItem: { flexDirection: 'row', alignItems: 'center', gap: 9, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: THEME.border.subtle },
  queueNumber: { color: THEME.text.muted, fontSize: 10, fontWeight: '800' },
  queueNumberActive: { color: THEME.brand.hover },
  queueSong: { flex: 1 },
  queueButtons: { flexDirection: 'row', gap: 4 },
  authWrap: { flex: 1, justifyContent: 'center', width: '100%', maxWidth: 460, alignSelf: 'center', padding: 20 },
  backButton: { alignSelf: 'flex-start', marginBottom: 20 },
  backText: { color: THEME.text.secondary, fontSize: 12, fontWeight: '700' },
  authCard: { padding: 21, borderRadius: 20, backgroundColor: THEME.bg.surface, borderWidth: 1, borderColor: THEME.border.default },
  primaryButton: { alignItems: 'center', justifyContent: 'center', minHeight: 44, marginTop: 15, borderRadius: 11, backgroundColor: THEME.brand.primary },
  primaryButtonPressed: { backgroundColor: THEME.brand.accent },
  primaryButtonText: { color: THEME.text.onBrand, fontSize: 12, fontWeight: '800' },
  secondaryButton: { alignItems: 'center', padding: 12 },
  secondaryText: { color: THEME.text.secondary, fontSize: 11, fontWeight: '700' },
  disabled: { opacity: .6 },
  switchAuth: { marginTop: 16, color: THEME.brand.hover, textAlign: 'center', fontSize: 10, fontWeight: '700' },
  playerScreen: { padding: 18, paddingBottom: 45 },
  playerTitle: { marginTop: 6, color: THEME.text.primary, fontSize: 28, fontWeight: '900', letterSpacing: -.8 },
  subtitle: { marginTop: 3, marginBottom: 16, color: THEME.text.secondary, fontSize: 13 },
  playerFrame: { width: '100%', aspectRatio: 16 / 9, overflow: 'hidden', justifyContent: 'center', borderRadius: 14, backgroundColor: THEME.bg.main, borderWidth: 1, borderColor: THEME.border.subtle },
  webView: { flex: 1, backgroundColor: THEME.bg.main },
  lyricPanel: { marginTop: 15, padding: 15, borderRadius: 15, backgroundColor: THEME.bg.surface, borderWidth: 1, borderColor: THEME.border.subtle },
  lyricLine: { marginTop: 8, padding: 9, borderRadius: 8, color: THEME.text.muted, fontSize: 12, lineHeight: 18 },
  lyricLineActive: { backgroundColor: THEME.brand.soft, color: THEME.brand.hover, fontWeight: '800' },
  licenseText: { marginTop: 12, color: THEME.text.muted, fontSize: 9 },
  busyOverlay: { ...StyleSheet.absoluteFill, alignItems: 'center', justifyContent: 'center', backgroundColor: THEME.bg.overlay },
});
