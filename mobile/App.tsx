import SplashOverlay from './SplashOverlay';
import AuthField from './AuthField';
import PasswordInput from './PasswordInput';
import { Ionicons } from '@expo/vector-icons';
import { StatusBar } from 'expo-status-bar';
import * as SecureStore from 'expo-secure-store';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Alert,
  KeyboardAvoidingView,
  Linking,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  TextInput,
  View,
  useColorScheme,
} from 'react-native';
import { WebView, type WebViewMessageEvent } from 'react-native-webview';
import { SafeAreaView } from 'react-native-safe-area-context';

const API_BASE_URL = (process.env.EXPO_PUBLIC_API_URL ?? 'http://localhost:8000/api').replace(/\/$/, '');
const TOKEN_KEY = 'singalong.api-token';
const THEME_KEY = 'awitify.theme';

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

const DARK_THEME: ThemeShape = THEME;

export const LIGHT_THEME: ThemeShape = {
  bg: { main: '#F6F3F7', header: '#FFFFFF', surface: '#FFFFFF', elevated: '#F1EDF3', input: '#F3EFF5', overlay: 'rgba(40, 30, 50, 0.35)' },
  brand: { primary: '#C6283D', accent: '#D8334A', hover: '#A81E32', soft: '#FDE8EC', softHover: '#FBD5DC', border: 'rgba(198, 40, 61, 0.45)', glow: 'rgba(198, 40, 61, 0.18)' },
  text: { primary: '#1D1921', secondary: '#5B5463', muted: '#7B7484', onBrand: '#FFFFFF' },
  border: { subtle: '#E6DFEA', default: '#D9D0DF', strong: '#C4B8CC' },
  focus: { ring: '#C6283D', shadow: 'rgba(198, 40, 61, 0.2)' },
  status: {
    success: '#1E8A5A', successBg: '#E6F5ED', successBorder: '#B4DFC7', successText: '#17663F',
    warning: '#9A6B00', warningBg: '#FFF4D6', warningBorder: '#ECD391', error: '#C0334F',
    errorBg: '#FDEAEE', errorBorder: '#F1B9C3', errorText: '#9B2339',
    danger: '#D63A3F', dangerHover: '#C42D32', dangerText: '#C42D32',
  },
};

type ThemeMode = 'system' | 'light' | 'dark';

const COVER_TONES = ['#B8705F', '#C93F55', '#B98543', '#4F7C99', '#B96F8E', '#5E9174', '#D07766', '#B49A45'];
const MAIN_TABS = ['Discover', 'For you', 'Favorites', 'Recently played', 'Recently added', 'Playlists', 'Queue', 'Lobby'];
const DRAWER_ITEMS: { tab: string; glyph: string; label?: string }[] = [
  { tab: 'Discover', glyph: '⌕' },
  { tab: 'For you', glyph: '★' },
  { tab: 'Recently added', glyph: '✦' },
  { tab: 'Favorites', glyph: '♡' },
  { tab: 'Recently played', glyph: '◷' },
  { tab: 'Playlists', glyph: '♫' },
  { tab: 'Queue', glyph: '≡' },
  { tab: 'Lobby', glyph: '⌂' },
  { tab: 'Account', glyph: '○', label: 'Account settings' },
];

type User = { id: number; name: string; email: string; role: string; two_factor_enabled?: boolean };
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
type LobbyMember = { id: number; name: string; is_host: boolean };
type LobbyItem = { id: number; position: number; song: { id: number; title: string; artist: string }; added_by: string | null };
type Lobby = {
  id: number;
  name: string;
  code: string;
  is_host: boolean;
  members: LobbyMember[];
  queue: LobbyItem[];
  now_playing: { song_id: number; paused: boolean } | null;
};
type ShelfCard = { key: string; title: string; sub: string; glyph: string; color: string; onPress: () => void };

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

function AppMain() {
  const systemScheme = useColorScheme();
  const [themeMode, setThemeMode] = useState<ThemeMode>('system');
  const isDark = themeMode === 'system' ? systemScheme !== 'light' : themeMode === 'dark';
  const theme = isDark ? DARK_THEME : LIGHT_THEME;
  const styles = useMemo(() => makeStyles(theme), [theme]);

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
  const [needsCode, setNeedsCode] = useState(false);
  const [twoFactorCode, setTwoFactorCode] = useState('');
  const [newPlaylistName, setNewPlaylistName] = useState('');
  const [showCreatePlaylist, setShowCreatePlaylist] = useState(false);
  const [playlistsOpen, setPlaylistsOpen] = useState(true);
  const [pickerSong, setPickerSong] = useState<Song | null>(null);
  const [menuOpen, setMenuOpen] = useState(false);
  const [profileName, setProfileName] = useState('');
  const [profileEmail, setProfileEmail] = useState('');
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [newPasswordConfirm, setNewPasswordConfirm] = useState('');
  const [tfaPassword, setTfaPassword] = useState('');
  const [tfaCode, setTfaCode] = useState('');
  const [tfaSetup, setTfaSetup] = useState<{ secret: string; url: string } | null>(null);
  const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null);
  const [lobby, setLobby] = useState<Lobby | null>(null);
  const [lobbyCode, setLobbyCode] = useState('');
  const [lobbyMessage, setLobbyMessage] = useState('');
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
    SecureStore.getItemAsync(THEME_KEY)
      .then((saved) => {
        if (saved === 'light' || saved === 'dark' || saved === 'system') setThemeMode(saved);
      })
      .catch(() => {});
  }, []);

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

  const loadLobby = useCallback(async () => {
    if (!token) return;
    try {
      const result = await apiRequest<{ lobby: Lobby | null; kicked: string | null }>('/lobby', token);
      setLobby(result.lobby);
      if (result.kicked) setLobbyMessage(`You were removed from ${result.kicked}.`);
    } catch {
      // The next refresh will try again.
    }
  }, [token]);

  const inRoom = lobby !== null;
  const pollLobby = activeTab === 'Lobby' || (activeTab === 'Discover' && inRoom);

  useEffect(() => {
    if (!token) {
      setLobby(null);
      return;
    }
    loadLobby();
    if (!pollLobby) return;
    const timer = setInterval(loadLobby, 5000);
    return () => clearInterval(timer);
  }, [token, pollLobby, loadLobby]);

  const recentlyAdded = useMemo(() => [...songs].sort((a, b) => b.id - a.id), [songs]);

  const visibleSongs = useMemo(() => {
    const source = activeTab === 'Favorites' ? favoriteSongs
      : activeTab === 'Recently played' ? recent.map((item) => item.song)
        : activeTab === 'For you' ? recommendations
          : activeTab === 'Recently added' ? recentlyAdded
            : activeTab === 'Playlists' ? playlistSongs
              : songs;
    const normalizedQuery = query.trim().toLowerCase();
    return source.filter((song) => {
      const matchesSearch = !normalizedQuery || `${song.title} ${song.artist} ${song.language}`.toLowerCase().includes(normalizedQuery);
      const matchesCategory = !categorySlug || song.category?.slug === categorySlug;
      return matchesSearch && matchesCategory;
    });
  }, [activeTab, categorySlug, favoriteSongs, playlistSongs, query, recent, recentlyAdded, recommendations, songs]);

  const shelfCards = useMemo<ShelfCard[]>(() => {
    const cards: ShelfCard[] = [];
    const goTab = (tab: string) => () => { setCategorySlug(''); setActiveTab(tab); };
    if (user && favoriteSongs.length) cards.push({ key: 'favorites', title: 'Favorites', sub: `${favoriteSongs.length} songs`, glyph: '♥', color: COVER_TONES[4], onPress: goTab('Favorites') });
    if (user && recent.length) cards.push({ key: 'recent', title: 'Recently played', sub: `${recent.length} songs`, glyph: '◷', color: COVER_TONES[3], onPress: goTab('Recently played') });
    if (user && recommendations.length) cards.push({ key: 'foryou', title: 'For you', sub: `${recommendations.length} songs`, glyph: '★', color: COVER_TONES[1], onPress: goTab('For you') });
    if (songs.length) cards.push({ key: 'added', title: 'Recently added', sub: `${songs.length} songs`, glyph: '✦', color: COVER_TONES[2], onPress: goTab('Recently added') });
    playlists.forEach((playlist, index) => {
      cards.push({
        key: `playlist-${playlist.id}`,
        title: playlist.name,
        sub: `Playlist · ${playlist.songs_count ?? 0} songs`,
        glyph: '♫',
        color: COVER_TONES[(index + 5) % COVER_TONES.length],
        onPress: () => { setSelectedPlaylistId(playlist.id); setCategorySlug(''); setActiveTab('Playlists'); },
      });
    });
    categories.forEach((category, index) => {
      const count = songs.filter((song) => song.category?.slug === category.slug).length;
      if (!count) return;
      cards.push({
        key: `category-${category.id}`,
        title: category.name,
        sub: `${count} songs`,
        glyph: '♪',
        color: COVER_TONES[(index + 1) % COVER_TONES.length],
        onPress: () => { setActiveTab('Discover'); setCategorySlug(category.slug); },
      });
    });
    return cards.slice(0, 20);
  }, [categories, favoriteSongs, playlists, recent, recommendations, songs, user]);

  async function submitAuth() {
    setError('');
    if (authMode === 'login' && needsCode && !twoFactorCode.trim()) {
      setError('Enter the 6-digit code from your authenticator app, or a recovery code.');
      return;
    }
    setBusy(true);
    try {
      const path = authMode === 'register' ? '/auth/register' : '/auth/login';
      const body = authMode === 'register'
        ? { name, email, password, password_confirmation: passwordConfirmation, device_name: 'Singalong mobile' }
        : { email, password, device_name: 'Singalong mobile', ...(needsCode ? { code: twoFactorCode.trim() } : {}) };
      const result = await apiRequest<{ user: User; token: string }>(path, null, 'POST', body);
      await SecureStore.setItemAsync(TOKEN_KEY, result.token);
      setToken(result.token);
      setUser(result.user);
      setProfileName(result.user.name);
      setProfileEmail(result.user.email);
      setAuthMode(null);
      setPassword('');
      setPasswordConfirmation('');
      setNeedsCode(false);
      setTwoFactorCode('');
      await refresh(result.token);
    } catch (requestError) {
      if (requestError instanceof ApiRequestError && requestError.status === 428) {
        setNeedsCode(true);
        setError('');
      } else {
        setError(requestError instanceof Error ? requestError.message : 'Sign in failed.');
      }
    } finally {
      setBusy(false);
    }
  }

  function closeAuth() {
    setAuthMode(null);
    setError('');
    setNeedsCode(false);
    setTwoFactorCode('');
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
    setRecommendations([]);
    setLobby(null);
    setTfaSetup(null);
    setRecoveryCodes(null);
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

  function changeTheme(mode: ThemeMode) {
    setThemeMode(mode);
    SecureStore.setItemAsync(THEME_KEY, mode).catch(() => {});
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
    setShowCreatePlaylist(false);
  }

  async function addToPlaylist(song: Song, playlistId: number) {
    setPickerSong(null);
    await runAction(
      () => apiRequest(`/playlists/${playlistId}/songs`, token, 'POST', { song_id: song.id }),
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

  async function saveProfile() {
    if (!token) return;
    await runAction(async () => {
      const result = await apiRequest<{ user: User }>('/auth/profile', token, 'PATCH', { name: profileName, email: profileEmail });
      setUser(result.user);
    }, 'Profile saved.');
  }

  async function updatePassword() {
    if (!token) return;
    if (!newPassword || newPassword !== newPasswordConfirm) {
      setError('The new passwords do not match.');
      return;
    }
    await runAction(async () => {
      await apiRequest('/auth/profile', token, 'PATCH', {
        current_password: currentPassword,
        password: newPassword,
        password_confirmation: newPasswordConfirm,
      });
      setCurrentPassword('');
      setNewPassword('');
      setNewPasswordConfirm('');
    }, 'Password updated.');
  }

  async function startTwoFactor() {
    await runAction(async () => {
      const result = await apiRequest<{ secret: string; otpauth_url: string }>('/two-factor', token, 'POST', { password: tfaPassword });
      setTfaSetup({ secret: result.secret, url: result.otpauth_url });
      setTfaPassword('');
    });
  }

  async function confirmTwoFactor() {
    await runAction(async () => {
      const result = await apiRequest<{ recovery_codes: string[] }>('/two-factor/confirm', token, 'POST', { code: tfaCode.trim() });
      setRecoveryCodes(result.recovery_codes);
      setTfaSetup(null);
      setTfaCode('');
      setUser((current) => (current ? { ...current, two_factor_enabled: true } : current));
    }, 'Two-factor authentication is on.');
  }

  async function cancelTwoFactorSetup() {
    await runAction(async () => {
      await apiRequest('/two-factor', token, 'DELETE');
      setTfaSetup(null);
      setTfaCode('');
    });
  }

  async function newRecoveryCodes() {
    await runAction(async () => {
      const result = await apiRequest<{ recovery_codes: string[] }>('/two-factor/recovery-codes', token, 'POST', { password: tfaPassword });
      setRecoveryCodes(result.recovery_codes);
      setTfaPassword('');
    });
  }

  async function turnOffTwoFactor() {
    await runAction(async () => {
      await apiRequest('/two-factor', token, 'DELETE', { password: tfaPassword });
      setRecoveryCodes(null);
      setTfaPassword('');
      setUser((current) => (current ? { ...current, two_factor_enabled: false } : current));
    }, 'Two-factor authentication is off.');
  }

  function openAuthenticator() {
    if (!tfaSetup) return;
    Linking.openURL(tfaSetup.url).catch(() => {
      Alert.alert('No authenticator app found', 'Install Google Authenticator, Microsoft Authenticator, or Authy, then type the setup key into it.');
    });
  }

  function shareRecoveryCodes() {
    if (!recoveryCodes) return;
    Share.share({ message: `Awitify recovery codes:\n${recoveryCodes.join('\n')}` }).catch(() => {});
  }

  async function lobbyAction(action: () => Promise<{ lobby: Lobby | null }>): Promise<boolean> {
    if (!token) {
      setAuthMode('login');
      return false;
    }
    setLobbyMessage('');
    setBusy(true);
    try {
      const result = await action();
      setLobby(result.lobby);
      return true;
    } catch (requestError) {
      const message = requestError instanceof Error ? requestError.message : 'The request could not be completed.';
      setLobbyMessage(message);
      if (activeTab !== 'Lobby' && activeTab !== 'Discover') Alert.alert('Room', message);
      return false;
    } finally {
      setBusy(false);
    }
  }

  async function createRoom() {
    await lobbyAction(() => apiRequest<{ lobby: Lobby | null }>('/lobby', token, 'POST'));
  }

  async function joinRoom() {
    const ok = await lobbyAction(() => apiRequest<{ lobby: Lobby | null }>('/lobby/join', token, 'POST', { code: lobbyCode.trim().toUpperCase() }));
    if (ok) setLobbyCode('');
  }

  function leaveRoom() {
    Alert.alert('Leave the room?', 'You can rejoin later with the code.', [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Leave', style: 'destructive', onPress: () => { lobbyAction(() => apiRequest<{ lobby: Lobby | null }>('/lobby/leave', token, 'DELETE')); } },
    ]);
  }

  function closeRoom() {
    Alert.alert('Close the room?', 'Everyone will be removed from the room.', [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Close room', style: 'destructive', onPress: () => { lobbyAction(() => apiRequest<{ lobby: Lobby | null }>('/lobby', token, 'DELETE')); } },
    ]);
  }

  function kickMember(member: LobbyMember) {
    Alert.alert(`Remove ${member.name}?`, 'They can rejoin with the room code.', [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Remove', style: 'destructive', onPress: () => { lobbyAction(() => apiRequest<{ lobby: Lobby | null }>(`/lobby/members/${member.id}`, token, 'DELETE')); } },
    ]);
  }

  async function removeLobbyItem(item: LobbyItem) {
    await lobbyAction(() => apiRequest<{ lobby: Lobby | null }>(`/lobby/queue/${item.id}`, token, 'DELETE'));
  }

  async function addToLobby(song: Song) {
    const ok = await lobbyAction(() => apiRequest<{ lobby: Lobby | null }>('/lobby/songs', token, 'POST', { song_id: song.id }));
    if (ok) Alert.alert('Done', 'Added to the room queue.');
  }

  function shareRoomCode() {
    if (!lobby) return;
    Share.share({ message: `Join my Awitify room! Code: ${lobby.code}` }).catch(() => {});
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
    return (
      <SafeAreaView style={styles.center}>
        <ActivityIndicator color={theme.brand.accent} size="large" />
        <Text style={styles.muted}>Connecting to Awitify…</Text>
      </SafeAreaView>
    );
  }

  if (selectedSong) {
    return (
      <SafeAreaView style={styles.screen}>
        <StatusBar style={isDark ? 'light' : 'dark'} />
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
    const tone = { bg: theme.bg.input, border: theme.border.default, focus: theme.brand.accent, text: theme.text.primary, muted: theme.text.muted };
    const registering = authMode === 'register';
    return (
      <SafeAreaView style={styles.screen}>
        <StatusBar style={isDark ? 'light' : 'dark'} />
        <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1 }}>
          <ScrollView contentContainerStyle={styles.authScroll} keyboardShouldPersistTaps="handled" showsVerticalScrollIndicator={false}>
            <Pressable onPress={closeAuth} hitSlop={8} style={styles.authBack}>
              <Ionicons name="chevron-back" size={18} color={theme.text.secondary} />
              <Text style={styles.backText}>Back to songs</Text>
            </Pressable>
            <View style={styles.authBrand}>
              <Image source={require('./assets/awitify-icon.png')} style={styles.authLogo} />
              <Text style={styles.authWord}>awit<Text style={styles.brandDot}>ify</Text></Text>
              <Text style={styles.authTag}>YOUR VOICE. YOUR STAGE.</Text>
            </View>
            <View style={styles.authCard}>
              <Text style={styles.authTitle}>{registering ? 'Create your account' : needsCode ? 'Verify it\u2019s you' : 'Welcome back'}</Text>
              <Text style={styles.authSub}>
                {needsCode
                  ? 'Open your authenticator app and enter the 6-digit code for Awitify. Lost your phone? Use a recovery code.'
                  : registering
                    ? 'Join Awitify to save favorites, playlists and your queue.'
                    : 'Sign in to your playlists, favorites and song queue.'}
              </Text>
              {registering ? <AuthField tone={tone} icon="person-outline" value={name} onChangeText={setName} placeholder="Your name" autoComplete="name" autoCapitalize="words" /> : null}
              {!needsCode ? (
                <>
                  <AuthField tone={tone} icon="mail-outline" value={email} onChangeText={setEmail} placeholder="Email address" keyboardType="email-address" autoComplete="email" />
                  <AuthField tone={tone} icon="lock-closed-outline" password value={password} onChangeText={setPassword} placeholder="Password (8+ characters)" autoComplete={registering ? 'new-password' : 'current-password'} />
                </>
              ) : (
                <AuthField tone={tone} icon="keypad-outline" value={twoFactorCode} onChangeText={setTwoFactorCode} placeholder="123456 or a recovery code" autoCorrect={false} autoComplete="one-time-code" autoFocus />
              )}
              {registering ? <AuthField tone={tone} icon="lock-closed-outline" password value={passwordConfirmation} onChangeText={setPasswordConfirmation} placeholder="Confirm password" autoComplete="new-password" /> : null}
              {error ? <Text style={styles.errorText}>{error}</Text> : null}
              <Pressable disabled={busy} onPress={submitAuth} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed, busy && styles.disabled]}>
                <Text style={styles.primaryButtonText}>{busy ? 'Please waitâ€¦' : registering ? 'Create account' : needsCode ? 'Verify and sign in' : 'Sign in'}</Text>
              </Pressable>
              {!needsCode ? (
                <Pressable onPress={() => { setAuthMode(authMode === 'login' ? 'register' : 'login'); setError(''); }}>
                  <Text style={styles.switchAuth}>{authMode === 'login' ? 'New here? Create an account' : 'Already have an account? Sign in'}</Text>
                </Pressable>
              ) : (
                <Pressable onPress={() => { setNeedsCode(false); setTwoFactorCode(''); setError(''); }}>
                  <Text style={styles.switchAuth}>Use a different account</Text>
                </Pressable>
              )}
            </View>
          </ScrollView>
        </KeyboardAvoidingView>
      </SafeAreaView>
    );
  }

  const isAdminLike = user?.role === 'admin';
  const displaySongs = activeTab === 'Queue' ? [] : visibleSongs;
  const showShelf = activeTab === 'Discover' && !query.trim() && !categorySlug && shelfCards.length > 0;
  const showHomeCards = activeTab === 'Discover';
  const initial = user ? user.name.slice(0, 1).toUpperCase() : '';

  const cardHead = (icon: string, title: string, description: string) => (
    <View style={styles.cardHead}>
      <View style={styles.cardIcon}><Ionicons name={icon as any} size={19} color={theme.brand.hover} /></View>
      <View style={styles.cardHeadCopy}>
        <Text style={styles.cardTitle}>{title}</Text>
        <Text style={styles.cardDesc}>{description}</Text>
      </View>
    </View>
  );

  const requireSignIn = () => { setError('Sign in to play songs and build your queue.'); setAuthMode('login'); };
  const renderSongRow = (song: Song, index: number) => {
    const isFavorite = favoriteSongs.some((item) => item.id === song.id);
    return (
      <View key={`${song.id}-${index}`} style={styles.songCard}>
        <Pressable style={[styles.songCover, { backgroundColor: COVER_TONES[(song.id + index) % COVER_TONES.length] }]} onPress={() => (user ? openSong(song) : requireSignIn())}>
          <Text style={styles.coverGlyph}>♫</Text>
        </Pressable>
        <Pressable style={styles.songInfo} onPress={() => (user ? openSong(song) : requireSignIn())}>
          <Text numberOfLines={1} style={styles.songTitle}>{song.title}</Text>
          <Text numberOfLines={1} style={styles.songArtist}>{song.artist}</Text>
          <Text numberOfLines={1} style={styles.songMeta}>{song.category?.name ?? 'Song'} · {formatDuration(song.duration_seconds)}</Text>
        </Pressable>
        <View style={styles.songActions}>
          <Pressable onPress={() => toggleFavorite(song)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}>
            <Text style={isFavorite ? styles.favoriteText : styles.miniText}>{isFavorite ? '♥' : '♡'}</Text>
          </Pressable>
          <Pressable onPress={() => addToQueue(song)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}>
            <Text style={styles.miniText}>＋</Text>
          </Pressable>
          {lobby ? (
            <Pressable onPress={() => addToLobby(song)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}>
              <Text style={styles.miniText}>⌂</Text>
            </Pressable>
          ) : null}
          {user ? (
            <Pressable onPress={() => setPickerSong(song)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}>
              <Text style={styles.miniText}>≡</Text>
            </Pressable>
          ) : null}
        </View>
      </View>
    );
  };

  const renderUpNext = () => (
    <View style={styles.upNext}>
      <View style={styles.upNextHead}>
        <Text style={styles.upNextLabel}>UP NEXT</Text>
        <View style={styles.countBadge}><Text style={styles.countBadgeText}>{queue.length}</Text></View>
        <Pressable onPress={() => setActiveTab('Queue')} style={({ pressed }) => [styles.manageButton, pressed && styles.pressedSoft]}>
          <Text style={styles.manageText}>Manage</Text>
        </Pressable>
      </View>
      {queue.length ? (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.upNextList}>
          {queue.map((item, index) => (
            <Pressable key={item.id} onPress={() => openSong(item.song)} style={[styles.upNextItem, index === 0 && styles.upNextItemFirst]}>
              <View style={[styles.upNextNumber, index === 0 && styles.upNextNumberFirst]}>
                <Text style={[styles.upNextNumberText, index === 0 && styles.upNextNumberTextFirst]}>{index + 1}</Text>
              </View>
              <View style={styles.upNextCopy}>
                <Text numberOfLines={1} style={styles.upNextTitle}>{item.song.title}</Text>
                <Text numberOfLines={1} style={styles.upNextArtist}>{item.song.artist}</Text>
              </View>
            </Pressable>
          ))}
        </ScrollView>
      ) : (
        <Text style={styles.upNextEmpty}>Your queue is empty. Tap ＋ on a song to add it.</Text>
      )}
    </View>
  );

  const renderPlaylistsCard = () => (
    <View style={styles.card}>
      <View style={styles.plHead}>
        <Pressable onPress={() => setPlaylistsOpen((open) => !open)} style={styles.plTitleRow}>
          <Text style={styles.cardTitle}>Playlists</Text>
          <View style={styles.countBadge}><Text style={styles.countBadgeText}>{playlists.length}</Text></View>
          <View style={styles.chevBadge}><Text style={styles.chevText}>{playlistsOpen ? '⌄' : '›'}</Text></View>
        </Pressable>
        <Pressable onPress={() => { setShowCreatePlaylist((open) => !open); setPlaylistsOpen(true); }} style={({ pressed }) => [styles.roundSmall, pressed && styles.pressedSoft]}>
          <Text style={styles.roundButtonText}>{showCreatePlaylist ? '×' : '+'}</Text>
        </Pressable>
      </View>
      {showCreatePlaylist ? (
        <View style={styles.createPlaylistRow}>
          <TextInput value={newPlaylistName} onChangeText={setNewPlaylistName} placeholder="Playlist name" placeholderTextColor={theme.text.muted} style={[styles.input, styles.flexInput]} maxLength={80} />
          <Pressable onPress={createPlaylist} style={({ pressed }) => [styles.smallButton, pressed && styles.primaryButtonPressed]}><Text style={styles.smallButtonText}>Create</Text></Pressable>
        </View>
      ) : null}
      {playlistsOpen ? (
        playlists.length ? playlists.slice(0, 5).map((playlist, index) => (
          <Pressable key={playlist.id} onPress={() => { setSelectedPlaylistId(playlist.id); setActiveTab('Playlists'); }} style={({ pressed }) => [styles.plRow, pressed && styles.pressedSoft]}>
            <View style={[styles.plThumb, { backgroundColor: COVER_TONES[(index + 5) % COVER_TONES.length] }]}><Text style={styles.plThumbText}>♫</Text></View>
            <Text numberOfLines={1} style={styles.plName}>{playlist.name}</Text>
            <Text style={styles.plCount}>{playlist.songs_count ?? 0}</Text>
          </Pressable>
        )) : <Text style={styles.muted}>No playlists yet. Tap + to create one.</Text>
      ) : null}
      {playlistsOpen && playlists.length > 5 ? (
        <Pressable onPress={() => setActiveTab('Playlists')}><Text style={styles.linkText}>See all {playlists.length} playlists</Text></Pressable>
      ) : null}
    </View>
  );

  const renderLobbyHomeCard = () => (
    <View style={styles.lobbyCard}>
      <View style={styles.lobbyTop}>
        <View style={styles.lobbyIcon}><Text style={styles.lobbyIconText}>⌂</Text></View>
        <View style={styles.cardHeadCopy}>
          <Text style={styles.lobbyEyebrow}>SING TOGETHER</Text>
          <Text style={styles.cardTitle}>Shared lobby</Text>
        </View>
      </View>
      {!user ? (
        <>
          <Text style={styles.cardDesc}>Sign in to create a room or join your friends.</Text>
          <Pressable onPress={() => setAuthMode('login')} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed]}><Text style={styles.primaryButtonText}>Sign in</Text></Pressable>
        </>
      ) : lobby ? (
        <>
          <Text style={styles.cardDesc}>{lobby.name} · {lobby.members.length} {lobby.members.length === 1 ? 'person' : 'people'} · {lobby.queue.length} in the queue</Text>
          <View style={styles.lobbyCodeBox}><Text style={styles.lobbyCode}>{lobby.code}</Text></View>
          <Pressable onPress={() => setActiveTab('Lobby')} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed]}><Text style={styles.primaryButtonText}>Open room</Text></Pressable>
        </>
      ) : (
        <>
          <Text style={styles.cardDesc}>Create a lobby or join one with a 6-character code. Add songs to the queue for everyone in the room.</Text>
          {lobbyMessage ? <Text style={styles.errorText}>{lobbyMessage}</Text> : null}
          <Pressable onPress={createRoom} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed]}><Text style={styles.primaryButtonText}>Create a room</Text></Pressable>
          <View style={styles.createPlaylistRow}>
            <TextInput value={lobbyCode} onChangeText={(text) => setLobbyCode(text.toUpperCase())} placeholder="Enter room code" placeholderTextColor={theme.text.muted} style={[styles.input, styles.flexInput]} maxLength={6} autoCapitalize="characters" autoCorrect={false} />
            <Pressable disabled={lobbyCode.length !== 6} onPress={joinRoom} style={({ pressed }) => [styles.smallButton, pressed && styles.primaryButtonPressed, lobbyCode.length !== 6 && styles.disabled]}><Text style={styles.smallButtonText}>Join</Text></Pressable>
          </View>
        </>
      )}
    </View>
  );

  const renderLobbyPanel = () => {
    if (!user) return renderLobbyHomeCard();
    if (!lobby) return renderLobbyHomeCard();
    return (
      <View style={styles.lobbyCard}>
        <Text style={styles.lobbyEyebrow}>{lobby.is_host ? 'YOU ARE THE HOST' : 'YOU ARE IN A ROOM'}</Text>
        <Text style={styles.sectionTitle}>{lobby.name}</Text>
        <View style={styles.lobbyCodeBox}>
          <Text style={styles.lobbyCode}>{lobby.code}</Text>
          <Text style={styles.songMeta}>Share this code with your friends</Text>
        </View>
        <View style={styles.lobbyActions}>
          <Pressable onPress={shareRoomCode} style={({ pressed }) => [styles.smallButton, pressed && styles.primaryButtonPressed]}><Text style={styles.smallButtonText}>Share code</Text></Pressable>
          {lobby.is_host
            ? <Pressable onPress={closeRoom} style={({ pressed }) => [styles.outlineButton, pressed && styles.pressedSoft]}><Text style={styles.removeText}>Close room</Text></Pressable>
            : <Pressable onPress={leaveRoom} style={({ pressed }) => [styles.outlineButton, pressed && styles.pressedSoft]}><Text style={styles.removeText}>Leave room</Text></Pressable>}
        </View>
        {lobbyMessage ? <Text style={styles.errorText}>{lobbyMessage}</Text> : null}

        <Text style={styles.lobbyHeading}>Members · {lobby.members.length}</Text>
        {lobby.members.map((member) => (
          <View key={member.id} style={styles.lobbyRow}>
            <View style={styles.lobbyAvatar}><Text style={styles.lobbyAvatarText}>{member.name.slice(0, 1).toUpperCase()}</Text></View>
            <Text numberOfLines={1} style={styles.lobbyName}>{member.name}{member.id === user.id ? ' (you)' : ''}</Text>
            {member.is_host ? <Text style={styles.hostBadge}>HOST</Text> : null}
            {lobby.is_host && !member.is_host
              ? <Pressable onPress={() => kickMember(member)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}><Text style={styles.removeText}>×</Text></Pressable>
              : null}
          </View>
        ))}

        <Text style={styles.lobbyHeading}>Room queue · {lobby.queue.length}</Text>
        {lobby.queue.length ? lobby.queue.map((item, index) => (
          <View key={item.id} style={styles.queueItem}>
            <Text style={[styles.queueNumber, index === 0 && styles.queueNumberActive]}>{String(index + 1).padStart(2, '0')}</Text>
            <View style={styles.queueSong}>
              <Text numberOfLines={1} style={styles.songTitle}>{item.song.title}</Text>
              <Text numberOfLines={1} style={styles.songArtist}>{item.song.artist}{item.added_by ? ` · added by ${item.added_by}` : ''}</Text>
            </View>
            {lobby.now_playing?.song_id === item.song.id ? <Text style={styles.hostBadge}>{lobby.now_playing.paused ? 'PAUSED' : 'NOW'}</Text> : null}
            {lobby.is_host
              ? <Pressable onPress={() => removeLobbyItem(item)} style={({ pressed }) => [styles.miniButton, pressed && styles.pressedSoft]}><Text style={styles.removeText}>×</Text></Pressable>
              : null}
          </View>
        )) : <Text style={styles.muted}>Nothing queued yet. Tap ⌂ on a song below to add it for everyone.</Text>}
      </View>
    );
  };

  const renderAccount = () => {
    if (!user) return null;
    const tfaOn = Boolean(user.two_factor_enabled);
    return (
      <View style={styles.section}>
        <Text style={styles.kicker}>YOUR ACCOUNT</Text>
        <Text style={styles.sectionTitle}>Account settings</Text>
        {error ? <Text style={styles.errorText}>{error}</Text> : null}

        <View style={styles.heroCard}>
          <View style={styles.heroAvatar}><Text style={styles.heroAvatarText}>{initial}</Text></View>
          <View style={styles.cardHeadCopy}>
            <Text numberOfLines={1} style={styles.heroName}>{user.name}</Text>
            <Text numberOfLines={1} style={styles.heroEmail}>{user.email}</Text>
            <View style={styles.chipRow}>
              <View style={[styles.roleChip, isAdminLike && styles.roleChipAdmin]}><Ionicons name={isAdminLike ? 'star' : 'mic'} size={12} color={isAdminLike ? theme.brand.hover : theme.text.secondary} /><Text style={[styles.roleChipText, isAdminLike && styles.roleChipTextAdmin]}>{isAdminLike ? 'Administrator' : 'Singer'}</Text></View>
              {tfaOn ? <View style={styles.roleChip}><Ionicons name="shield-checkmark" size={12} color={theme.status.success} /><Text style={styles.roleChipText}>2-step on</Text></View> : null}
            </View>
          </View>
        </View>

        <View style={styles.card}>
          {cardHead('person-outline', 'Profile information', 'Update the display name and email linked to your account.')}
          <TextInput value={profileName} onChangeText={setProfileName} placeholder="Your name" placeholderTextColor={theme.text.muted} style={styles.input} />
          <TextInput value={profileEmail} onChangeText={setProfileEmail} placeholder="Email address" placeholderTextColor={theme.text.muted} style={styles.input} keyboardType="email-address" autoCapitalize="none" />
          <Pressable onPress={saveProfile} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed]}><Text style={styles.primaryButtonText}>Save profile</Text></Pressable>
        </View>

        <View style={styles.card}>
          {cardHead('key-outline', 'Change password', 'Choose a strong password to keep your playlists and queue protected.')}
          <PasswordInput value={currentPassword} onChangeText={setCurrentPassword} placeholder="Current password" placeholderTextColor={theme.text.muted} style={styles.input} secureTextEntry />
          <PasswordInput value={newPassword} onChangeText={setNewPassword} placeholder="New password (8+ characters)" placeholderTextColor={theme.text.muted} style={styles.input} secureTextEntry />
          <PasswordInput value={newPasswordConfirm} onChangeText={setNewPasswordConfirm} placeholder="Confirm new password" placeholderTextColor={theme.text.muted} style={styles.input} secureTextEntry />
          <Pressable onPress={updatePassword} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed]}><Text style={styles.primaryButtonText}>Update password</Text></Pressable>
        </View>

        <View style={styles.card}>
          {cardHead('shield-checkmark-outline', 'Two-factor authentication', 'Add a second step at sign-in using a 6-digit code from an authenticator app.')}
          {recoveryCodes ? (
            <View style={styles.codesBox}>
              <Text style={styles.codesNote}>Save your recovery codes now. Each works once if you lose your phone, and they will not be shown again.</Text>
              <View style={styles.codesGrid}>
                {recoveryCodes.map((code) => <Text key={code} selectable style={styles.codeChip}>{code}</Text>)}
              </View>
              <View style={styles.lobbyActions}>
                <Pressable onPress={shareRecoveryCodes} style={({ pressed }) => [styles.smallButton, pressed && styles.primaryButtonPressed]}><Text style={styles.smallButtonText}>Save codes</Text></Pressable>
                <Pressable onPress={() => setRecoveryCodes(null)} style={({ pressed }) => [styles.outlineButton, pressed && styles.pressedSoft]}><Text style={styles.secondaryText}>I saved them</Text></Pressable>
              </View>
            </View>
          ) : null}
          {tfaOn ? (
            <>
              <Text style={styles.cardDesc}>Your account is protected. Confirm your password to create new recovery codes or turn this off.</Text>
              <PasswordInput value={tfaPassword} onChangeText={setTfaPassword} placeholder="Confirm your password" placeholderTextColor={theme.text.muted} style={styles.input} secureTextEntry />
              <View style={styles.lobbyActions}>
                <Pressable disabled={!tfaPassword} onPress={newRecoveryCodes} style={({ pressed }) => [styles.outlineButton, pressed && styles.pressedSoft, !tfaPassword && styles.disabled]}><Text style={styles.secondaryText}>New recovery codes</Text></Pressable>
                <Pressable disabled={!tfaPassword} onPress={turnOffTwoFactor} style={({ pressed }) => [styles.outlineButton, pressed && styles.pressedSoft, !tfaPassword && styles.disabled]}><Text style={styles.removeText}>Turn off</Text></Pressable>
              </View>
            </>
          ) : tfaSetup ? (
            <>
              <Text style={styles.cardDesc}>1. Open your authenticator app (Google Authenticator, Microsoft Authenticator, or Authy) and add an account with this setup key:</Text>
              <Text selectable style={styles.secretBox}>{tfaSetup.secret.replace(/(.{4})/g, '$1 ').trim()}</Text>
              <Pressable onPress={openAuthenticator} style={({ pressed }) => [styles.outlineButton, pressed && styles.pressedSoft]}><Text style={styles.secondaryText}>Open in authenticator app</Text></Pressable>
              <Text style={styles.cardDesc}>2. Enter the 6-digit code your app shows:</Text>
              <TextInput value={tfaCode} onChangeText={setTfaCode} placeholder="123456" placeholderTextColor={theme.text.muted} style={styles.input} keyboardType="number-pad" maxLength={7} />
              <View style={styles.lobbyActions}>
                <Pressable disabled={tfaCode.trim().length < 6} onPress={confirmTwoFactor} style={({ pressed }) => [styles.smallButton, pressed && styles.primaryButtonPressed, tfaCode.trim().length < 6 && styles.disabled]}><Text style={styles.smallButtonText}>Confirm and turn on</Text></Pressable>
                <Pressable onPress={cancelTwoFactorSetup} style={({ pressed }) => [styles.outlineButton, pressed && styles.pressedSoft]}><Text style={styles.secondaryText}>Cancel</Text></Pressable>
              </View>
            </>
          ) : (
            <>
              <Text style={styles.cardDesc}>You will need an authenticator app such as Google Authenticator, Microsoft Authenticator, or Authy.</Text>
              <PasswordInput value={tfaPassword} onChangeText={setTfaPassword} placeholder="Confirm your password to begin" placeholderTextColor={theme.text.muted} style={styles.input} secureTextEntry />
              <Pressable disabled={!tfaPassword} onPress={startTwoFactor} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed, !tfaPassword && styles.disabled]}><Text style={styles.primaryButtonText}>Turn on</Text></Pressable>
            </>
          )}
        </View>

        <View style={styles.card}>
          {cardHead('contrast-outline', 'Appearance', 'Choose how Awitify looks on this phone.')}
          <View style={styles.segmented}>
            {(['light', 'dark', 'system'] as ThemeMode[]).map((mode) => (
              <Pressable key={mode} onPress={() => changeTheme(mode)} style={[styles.segment, themeMode === mode && styles.segmentActive]}>
                <><Ionicons name={mode === 'light' ? 'sunny-outline' : mode === 'dark' ? 'moon-outline' : 'phone-portrait-outline'} size={14} color={themeMode === mode ? theme.text.onBrand : theme.text.secondary} /><Text style={[styles.segmentText, themeMode === mode && styles.segmentTextActive]}>{mode === 'light' ? 'Light' : mode === 'dark' ? 'Dark' : 'System'}</Text></>
              </Pressable>
            ))}
          </View>
        </View>

        <Pressable onPress={signOut} style={({ pressed }) => [styles.outlineButton, styles.signOutButton, pressed && styles.pressedSoft]}><Text style={styles.removeText}>Sign out</Text></Pressable>
      </View>
    );
  };

  return (
    <SafeAreaView style={styles.screen}>
      <StatusBar style={isDark ? 'light' : 'dark'} />
      <ScrollView contentContainerStyle={styles.page} keyboardShouldPersistTaps="handled">
        <View style={styles.topRow}>
          <Pressable accessibilityLabel="Open menu" onPress={() => setMenuOpen(true)} style={({ pressed }) => [styles.roundButton, pressed && styles.pressedSoft]}>
            <Text style={styles.roundButtonText}>☰</Text>
          </Pressable>
          <View>
            <Text style={styles.brand}>awit<Text style={styles.brandDot}>ify</Text></Text>
            <Text style={styles.brandCaption}>YOUR VOICE. YOUR STAGE.</Text>
          </View>
          <View style={styles.topActions}>
            <Pressable accessibilityLabel="Switch between dark and light mode" onPress={() => changeTheme(isDark ? 'light' : 'dark')} style={({ pressed }) => [styles.roundButton, pressed && styles.pressedSoft]}>
              <Text style={styles.roundButtonText}>{isDark ? '☀' : '☾'}</Text>
            </Pressable>
            {user
              ? <Pressable accessibilityLabel="Account settings" onPress={() => setActiveTab('Account')} style={({ pressed }) => [styles.avatarButton, pressed && styles.pressedSoft]}><Text style={styles.avatarText}>{initial}</Text></Pressable>
              : <Pressable style={({ pressed }) => [styles.signInButton, pressed && styles.pressedSoft]} onPress={() => setAuthMode('login')}><Text style={styles.signInText}>Sign in</Text></Pressable>}
          </View>
        </View>

        {user && activeTab !== 'Account' ? renderUpNext() : null}

        {activeTab !== 'Account' ? (
          <View style={styles.searchPill}>
            <Text style={styles.searchGlyph}>⌕</Text>
            <TextInput value={query} onChangeText={setQuery} placeholder="Search songs or artists" placeholderTextColor={theme.text.muted} style={styles.searchField} returnKeyType="search" />
            {query ? <Pressable onPress={() => setQuery('')}><Text style={styles.searchClear}>×</Text></Pressable> : null}
          </View>
        ) : null}

        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.tabs}>
          {MAIN_TABS.map((tab) => (
            <Pressable key={tab} onPress={() => { setActiveTab(tab); if (tab !== 'Discover') setCategorySlug(''); }} style={({ pressed }) => [styles.tab, activeTab === tab && styles.tabActive, pressed && styles.pressedSoft]}>
              <Text style={[styles.tabText, activeTab === tab && styles.tabTextActive]}>{tab}</Text>
            </Pressable>
          ))}
        </ScrollView>

        {activeTab === 'Account' ? renderAccount() : null}

        {activeTab === 'Lobby' ? <View style={styles.section}>{renderLobbyPanel()}</View> : null}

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
              <TextInput value={newPlaylistName} onChangeText={setNewPlaylistName} placeholder="New playlist name" placeholderTextColor={theme.text.muted} style={[styles.input, styles.flexInput]} maxLength={80} />
              <Pressable onPress={createPlaylist} style={({ pressed }) => [styles.smallButton, pressed && styles.primaryButtonPressed]}><Text style={styles.smallButtonText}>Create</Text></Pressable>
            </View>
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

        {activeTab !== 'Account' && activeTab !== 'Queue' ? (
          <View style={styles.section}>
            <View style={styles.sectionHeading}>
              <View>
                <Text style={styles.kicker}>{activeTab === 'For you' ? 'PICKS FOR YOUR NEXT MIC DROP' : 'SING YOUR FAVORITES'}</Text>
                <Text style={styles.sectionTitle}>{activeTab === 'Discover' ? 'Song library' : activeTab === 'Lobby' ? 'Add songs to the room' : activeTab}</Text>
              </View>
              <Text style={styles.countText}>{displaySongs.length} tracks</Text>
            </View>
            {activeTab === 'Discover' ? (
              <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.chips}>
                <Pressable onPress={() => setCategorySlug('')} style={({ pressed }) => [styles.chip, !categorySlug && styles.chipActive, pressed && styles.pressedSoft]}><Text style={[styles.chipText, !categorySlug && styles.chipTextActive]}>All</Text></Pressable>
                {categories.map((category) => (
                  <Pressable key={category.id} onPress={() => setCategorySlug(category.slug)} style={({ pressed }) => [styles.chip, categorySlug === category.slug && styles.chipActive, pressed && styles.pressedSoft]}>
                    <Text style={[styles.chipText, categorySlug === category.slug && styles.chipTextActive]}>{category.name}</Text>
                  </Pressable>
                ))}
              </ScrollView>
            ) : null}

            {showShelf ? (
              <View style={styles.shelf}>
                <Text style={styles.shelfTitle}>Jump back in</Text>
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.shelfList}>
                  {shelfCards.map((card) => (
                    <Pressable key={card.key} onPress={card.onPress} style={({ pressed }) => [styles.shelfCard, pressed && styles.pressedSoft]}>
                      <View style={[styles.shelfArt, { backgroundColor: card.color }]}><Text style={styles.shelfArtText}>{card.glyph}</Text></View>
                      <Text numberOfLines={1} style={styles.shelfName}>{card.title}</Text>
                      <Text numberOfLines={1} style={styles.shelfSub}>{card.sub}</Text>
                    </Pressable>
                  ))}
                </ScrollView>
              </View>
            ) : null}

            {error ? <Text style={styles.errorText}>{error}</Text> : null}
            {displaySongs.length ? displaySongs.map(renderSongRow) : (
              <View style={styles.emptyPanel}><Text style={styles.emptyText}>{activeTab === 'Discover' ? 'No catalog tracks yet. Ask an administrator to add rights-verified songs.' : 'Nothing here yet. Browse the catalog to get started.'}</Text></View>
            )}
          </View>
        ) : null}

        {showHomeCards ? (
          <View style={styles.section}>
            {user ? renderPlaylistsCard() : null}
            {renderLobbyHomeCard()}
          </View>
        ) : null}

        <Text style={styles.footerText}>The web and mobile apps use the same Laravel API and PostgreSQL data.</Text>
      </ScrollView>

      <Modal visible={menuOpen} transparent animationType="fade" statusBarTranslucent onRequestClose={() => setMenuOpen(false)}>
        <View style={styles.drawerWrap}>
          <SafeAreaView style={styles.drawer}>
            <View style={styles.drawerHead}>
              <Text style={styles.brand}>awit<Text style={styles.brandDot}>ify</Text></Text>
              <Pressable accessibilityLabel="Close menu" onPress={() => setMenuOpen(false)} style={({ pressed }) => [styles.roundButton, pressed && styles.pressedSoft]}>
                <Text style={styles.roundButtonText}>✕</Text>
              </Pressable>
            </View>
            <Text style={styles.drawerLabel}>LIBRARY</Text>
            <ScrollView style={styles.drawerScroll}>
              {DRAWER_ITEMS.map((item) => {
                const active = activeTab === item.tab;
                return (
                  <Pressable
                    key={item.tab}
                    onPress={() => {
                      setMenuOpen(false);
                      if (item.tab === 'Account' && !user) { setAuthMode('login'); return; }
                      setActiveTab(item.tab);
                      if (item.tab !== 'Discover') setCategorySlug('');
                    }}
                    style={({ pressed }) => [styles.drawerItem, active && styles.drawerItemActive, pressed && styles.pressedSoft]}
                  >
                    <Text style={[styles.drawerGlyph, active && styles.drawerGlyphActive]}>{item.glyph}</Text>
                    <Text style={[styles.drawerText, active && styles.drawerTextActive]}>{item.label ?? item.tab}</Text>
                  </Pressable>
                );
              })}
            </ScrollView>
            <View style={styles.drawerFooter}>
              <Pressable onPress={() => changeTheme(isDark ? 'light' : 'dark')} style={({ pressed }) => [styles.drawerItem, pressed && styles.pressedSoft]}>
                <Text style={styles.drawerGlyph}>{isDark ? '☀' : '☾'}</Text>
                <Text style={styles.drawerText}>{isDark ? 'Light mode' : 'Dark mode'}</Text>
              </Pressable>
              {user ? (
                <View style={styles.drawerProfile}>
                  <View style={styles.avatarButton}><Text style={styles.avatarText}>{initial}</Text></View>
                  <View style={styles.cardHeadCopy}>
                    <Text numberOfLines={1} style={styles.drawerProfileName}>{user.name}</Text>
                    <Text style={styles.songMeta}>Account settings</Text>
                  </View>
                  <Pressable onPress={() => { setMenuOpen(false); signOut(); }} style={({ pressed }) => [styles.outlineButton, pressed && styles.pressedSoft]}>
                    <Text style={styles.removeText}>Sign out</Text>
                  </Pressable>
                </View>
              ) : (
                <Pressable onPress={() => { setMenuOpen(false); setAuthMode('login'); }} style={({ pressed }) => [styles.primaryButton, pressed && styles.primaryButtonPressed]}>
                  <Text style={styles.primaryButtonText}>Sign in</Text>
                </Pressable>
              )}
            </View>
          </SafeAreaView>
          <Pressable accessibilityLabel="Close menu" style={styles.drawerBackdrop} onPress={() => setMenuOpen(false)} />
        </View>
      </Modal>

      <Modal visible={pickerSong !== null} transparent animationType="slide" onRequestClose={() => setPickerSong(null)}>
        <Pressable style={styles.modalBackdrop} onPress={() => setPickerSong(null)}>
          <Pressable style={styles.sheet} onPress={() => {}}>
            <Text style={styles.sheetTitle}>Add to playlist</Text>
            <Text numberOfLines={1} style={styles.muted}>{pickerSong?.title}</Text>
            {playlists.length ? playlists.map((playlist) => (
              <Pressable key={playlist.id} onPress={() => { if (pickerSong) addToPlaylist(pickerSong, playlist.id); }} style={({ pressed }) => [styles.sheetRow, pressed && styles.pressedSoft]}>
                <Text numberOfLines={1} style={styles.sheetRowText}>{playlist.name}</Text>
                <Text style={styles.plCount}>{playlist.songs_count ?? 0}</Text>
              </Pressable>
            )) : <Text style={styles.muted}>No playlists yet. Create one from the Playlists card on Discover.</Text>}
            <Pressable onPress={() => setPickerSong(null)} style={styles.secondaryButton}><Text style={styles.secondaryText}>Cancel</Text></Pressable>
          </Pressable>
        </Pressable>
      </Modal>

      {busy ? <View style={styles.busyOverlay}><ActivityIndicator color={theme.text.onBrand} /></View> : null}
    </SafeAreaView>
  );
}

function makeStyles(t: ThemeShape) {
  return StyleSheet.create({
    screen: { flex: 1, backgroundColor: t.bg.main },
    page: { width: '100%', maxWidth: 850, alignSelf: 'center', paddingHorizontal: 16, paddingTop: 12, paddingBottom: 56 },
    center: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 12, backgroundColor: t.bg.main },

    topRow: { flexDirection: 'row', alignItems: 'center', gap: 12, marginBottom: 14 },
    brand: { color: t.text.primary, fontSize: 26, fontWeight: '900', letterSpacing: -1.2 },
    brandDot: { color: t.brand.accent },
    brandCaption: { marginTop: 1, color: t.text.muted, fontSize: 8, fontWeight: '800', letterSpacing: 1.8 },
    topActions: { flexDirection: 'row', alignItems: 'center', gap: 10, marginLeft: 'auto' },
    roundButton: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center', borderRadius: 20, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.surface },
    roundSmall: { width: 32, height: 32, alignItems: 'center', justifyContent: 'center', borderRadius: 16, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.elevated },
    roundButtonText: { color: t.text.primary, fontSize: 18, fontWeight: '700', lineHeight: 22 },
    avatarButton: { width: 40, height: 40, alignItems: 'center', justifyContent: 'center', borderRadius: 20, backgroundColor: t.brand.primary },
    avatarText: { color: t.text.onBrand, fontSize: 15, fontWeight: '800' },
    signInButton: { paddingHorizontal: 16, paddingVertical: 10, borderRadius: 20, backgroundColor: t.brand.primary },
    signInText: { color: t.text.onBrand, fontSize: 12, fontWeight: '800' },
    pressedSoft: { backgroundColor: t.brand.softHover, borderColor: t.brand.accent },

    upNext: { marginBottom: 12, padding: 12, borderRadius: 16, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.surface },
    upNextHead: { flexDirection: 'row', alignItems: 'center', gap: 10 },
    upNextLabel: { color: t.text.muted, fontSize: 11, fontWeight: '800', letterSpacing: 1.6 },
    manageButton: { marginLeft: 'auto', paddingHorizontal: 14, paddingVertical: 6, borderRadius: 999, borderWidth: 1, borderColor: t.brand.border, backgroundColor: t.brand.soft },
    manageText: { color: t.brand.hover, fontSize: 11, fontWeight: '700' },
    upNextList: { gap: 8, paddingTop: 10 },
    upNextItem: { width: 190, flexDirection: 'row', alignItems: 'center', gap: 9, padding: 8, borderRadius: 12, borderWidth: 1, borderColor: t.border.subtle, backgroundColor: t.bg.elevated },
    upNextItemFirst: { borderColor: t.brand.border, backgroundColor: t.brand.soft },
    upNextNumber: { width: 26, height: 26, alignItems: 'center', justifyContent: 'center', borderRadius: 7, backgroundColor: t.border.default },
    upNextNumberFirst: { backgroundColor: t.brand.primary },
    upNextNumberText: { color: t.text.secondary, fontSize: 12, fontWeight: '800' },
    upNextNumberTextFirst: { color: t.text.onBrand },
    upNextCopy: { flex: 1, minWidth: 0 },
    upNextTitle: { color: t.text.primary, fontSize: 12, fontWeight: '700' },
    upNextArtist: { marginTop: 1, color: t.text.muted, fontSize: 10 },
    upNextEmpty: { marginTop: 8, color: t.text.muted, fontSize: 12 },
    countBadge: { minWidth: 22, height: 22, alignItems: 'center', justifyContent: 'center', paddingHorizontal: 6, borderRadius: 11, backgroundColor: t.brand.soft },
    countBadgeText: { color: t.brand.hover, fontSize: 11, fontWeight: '800' },

    searchPill: { flexDirection: 'row', alignItems: 'center', gap: 8, height: 48, paddingHorizontal: 16, borderRadius: 999, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.surface },
    searchGlyph: { color: t.text.muted, fontSize: 18 },
    searchField: { flex: 1, height: 46, color: t.text.primary, fontSize: 14 },
    searchClear: { color: t.text.muted, fontSize: 22, paddingHorizontal: 4 },

    tabs: { gap: 8, paddingVertical: 14 },
    tab: { paddingVertical: 9, paddingHorizontal: 14, borderRadius: 999, backgroundColor: t.bg.surface, borderWidth: 1, borderColor: t.border.default },
    tabActive: { backgroundColor: t.brand.primary, borderColor: t.brand.primary },
    tabText: { color: t.text.secondary, fontSize: 12, fontWeight: '700' },
    tabTextActive: { color: t.text.onBrand },

    section: { marginTop: 4, gap: 0 },
    sectionHeading: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-end', marginBottom: 12 },
    kicker: { color: t.brand.hover, fontSize: 9, fontWeight: '900', letterSpacing: 1.5 },
    sectionTitle: { marginTop: 4, color: t.text.primary, fontSize: 22, fontWeight: '800', letterSpacing: -0.5 },
    countText: { color: t.text.muted, fontSize: 11 },
    chips: { gap: 8, paddingBottom: 14 },
    chip: { paddingVertical: 8, paddingHorizontal: 13, borderRadius: 999, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.surface },
    chipActive: { borderColor: t.brand.border, backgroundColor: t.brand.soft },
    chipText: { color: t.text.secondary, fontSize: 11, fontWeight: '700' },
    chipTextActive: { color: t.brand.hover },

    shelf: { marginBottom: 14 },
    shelfTitle: { marginBottom: 8, color: t.text.primary, fontSize: 16, fontWeight: '800' },
    shelfList: { gap: 10, paddingBottom: 4 },
    shelfCard: { width: 128, padding: 8, borderRadius: 14, borderWidth: 1, borderColor: t.border.subtle, backgroundColor: t.bg.surface },
    shelfArt: { width: '100%', aspectRatio: 1, alignItems: 'center', justifyContent: 'center', marginBottom: 8, borderRadius: 10 },
    shelfArtText: { color: '#FFFFFF', fontSize: 30, fontWeight: '700' },
    shelfName: { color: t.text.primary, fontSize: 13, fontWeight: '800' },
    shelfSub: { marginTop: 2, color: t.text.muted, fontSize: 11 },

    songCard: { flexDirection: 'row', alignItems: 'center', gap: 10, marginBottom: 8, padding: 10, borderRadius: 16, backgroundColor: t.bg.surface, borderWidth: 1, borderColor: t.border.subtle },
    songCover: { width: 46, height: 46, alignItems: 'center', justifyContent: 'center', borderRadius: 12 },
    coverGlyph: { color: '#FFFFFF', fontSize: 22, fontWeight: '700' },
    songInfo: { flex: 1, minWidth: 0 },
    songTitle: { color: t.text.primary, fontSize: 14, fontWeight: '800' },
    songArtist: { marginTop: 2, color: t.text.secondary, fontSize: 12 },
    songMeta: { marginTop: 3, color: t.text.muted, fontSize: 10 },
    songActions: { flexDirection: 'row', gap: 2 },
    miniButton: { minWidth: 30, height: 32, alignItems: 'center', justifyContent: 'center', borderRadius: 9 },
    miniText: { color: t.text.secondary, fontSize: 16, fontWeight: '700' },
    favoriteText: { color: t.brand.accent, fontSize: 16, fontWeight: '800' },
    removeText: { color: t.status.dangerText, fontSize: 13, fontWeight: '800' },

    emptyPanel: { padding: 18, borderRadius: 14, borderWidth: 1, borderStyle: 'dashed', borderColor: t.border.strong },
    emptyText: { color: t.text.secondary, textAlign: 'center', fontSize: 12, lineHeight: 18 },
    muted: { marginTop: 6, color: t.text.secondary, fontSize: 12, lineHeight: 18 },
    errorText: { marginVertical: 9, color: t.status.errorText, fontSize: 12, lineHeight: 18 },
    footerText: { marginTop: 28, color: t.text.muted, textAlign: 'center', fontSize: 10, lineHeight: 15 },
    linkText: { marginTop: 8, color: t.brand.hover, fontSize: 12, fontWeight: '700' },
    hintText: { color: t.text.muted, fontSize: 11 },

    card: { marginTop: 12, padding: 16, borderRadius: 18, borderWidth: 1, borderColor: t.border.subtle, backgroundColor: t.bg.surface },
    cardHead: { flexDirection: 'row', alignItems: 'flex-start', gap: 12, marginBottom: 4 },
    cardHeadCopy: { flex: 1, minWidth: 0 },
    cardIcon: { width: 38, height: 38, alignItems: 'center', justifyContent: 'center', borderRadius: 11, backgroundColor: t.brand.soft },
    cardIconText: { color: t.brand.hover, fontSize: 17 },
    cardTitle: { color: t.text.primary, fontSize: 16, fontWeight: '800' },
    cardDesc: { marginTop: 4, color: t.text.secondary, fontSize: 12, lineHeight: 18 },

    plHead: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
    plTitleRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
    chevBadge: { width: 24, height: 24, alignItems: 'center', justifyContent: 'center', borderRadius: 12, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.elevated },
    chevText: { color: t.text.secondary, fontSize: 14, fontWeight: '800', lineHeight: 16 },
    plRow: { flexDirection: 'row', alignItems: 'center', gap: 10, marginTop: 8, padding: 6, borderRadius: 12 },
    plThumb: { width: 34, height: 34, alignItems: 'center', justifyContent: 'center', borderRadius: 9 },
    plThumbText: { color: '#FFFFFF', fontSize: 15 },
    plName: { flex: 1, color: t.text.primary, fontSize: 13, fontWeight: '700' },
    plCount: { color: t.text.muted, fontSize: 12 },

    lobbyCard: { marginTop: 12, padding: 16, borderRadius: 18, borderWidth: 1, borderColor: t.brand.border, backgroundColor: t.brand.soft },
    lobbyTop: { flexDirection: 'row', alignItems: 'center', gap: 12 },
    lobbyIcon: { width: 42, height: 42, alignItems: 'center', justifyContent: 'center', borderRadius: 12, backgroundColor: t.brand.primary },
    lobbyIconText: { color: t.text.onBrand, fontSize: 20 },
    lobbyEyebrow: { color: t.text.muted, fontSize: 9, fontWeight: '800', letterSpacing: 1.4 },
    lobbyCodeBox: { alignItems: 'center', marginTop: 14, paddingVertical: 14, borderRadius: 12, borderWidth: 1, borderStyle: 'dashed', borderColor: t.brand.border, backgroundColor: t.bg.input },
    lobbyCode: { color: t.brand.hover, fontSize: 28, fontWeight: '900', letterSpacing: 8 },
    lobbyActions: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 14 },
    lobbyHeading: { marginTop: 18, marginBottom: 4, color: t.text.muted, fontSize: 10, fontWeight: '900', letterSpacing: 1.5, textTransform: 'uppercase' },
    lobbyRow: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingVertical: 8 },
    lobbyAvatar: { width: 30, height: 30, alignItems: 'center', justifyContent: 'center', borderRadius: 15, backgroundColor: t.bg.elevated },
    lobbyAvatarText: { color: t.text.primary, fontSize: 12, fontWeight: '800' },
    lobbyName: { flex: 1, color: t.text.primary, fontSize: 13, fontWeight: '700' },
    hostBadge: { paddingHorizontal: 8, paddingVertical: 3, overflow: 'hidden', borderRadius: 999, backgroundColor: t.brand.primary, color: t.text.onBrand, fontSize: 8, fontWeight: '900', letterSpacing: 1 },

    playlistBar: { marginBottom: 14 },
    playlistSelector: { flexDirection: 'row', flexWrap: 'wrap', gap: 8 },
    createPlaylistRow: { flexDirection: 'row', gap: 8, marginTop: 12 },
    input: { minHeight: 46, marginTop: 12, paddingHorizontal: 14, borderRadius: 12, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.input, color: t.text.primary, fontSize: 14 },
    flexInput: { flex: 1, marginTop: 0 },
    smallButton: { alignItems: 'center', justifyContent: 'center', minHeight: 40, paddingHorizontal: 16, borderRadius: 999, backgroundColor: t.brand.primary },
    smallButtonText: { color: t.text.onBrand, fontSize: 12, fontWeight: '800' },
    outlineButton: { alignItems: 'center', justifyContent: 'center', minHeight: 40, paddingHorizontal: 16, borderRadius: 999, borderWidth: 1, borderColor: t.border.strong, backgroundColor: t.bg.surface },
    signOutButton: { marginTop: 16, marginBottom: 4 },

    queueCount: { color: t.brand.hover, fontSize: 14, fontWeight: '800' },
    queueItem: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingVertical: 10, borderBottomWidth: 1, borderBottomColor: t.border.subtle },
    queueNumber: { color: t.text.muted, fontSize: 11, fontWeight: '800' },
    queueNumberActive: { color: t.brand.hover },
    queueSong: { flex: 1, minWidth: 0 },
    queueButtons: { flexDirection: 'row', gap: 4 },

    authWrap: { flex: 1, justifyContent: 'center', width: '100%', maxWidth: 460, alignSelf: 'center', padding: 20 },
    backButton: { alignSelf: 'flex-start', marginBottom: 20 },
    backText: { color: t.text.secondary, fontSize: 13, fontWeight: '700' },
    authCard: { marginTop: 8, paddingHorizontal: 22, paddingTop: 24, paddingBottom: 26, borderRadius: 28, backgroundColor: t.bg.surface, borderWidth: 1, borderColor: t.border.default },
    primaryButton: { alignItems: 'center', justifyContent: 'center', minHeight: 46, marginTop: 14, borderRadius: 999, backgroundColor: t.brand.primary },
    primaryButtonPressed: { backgroundColor: t.brand.accent },
    primaryButtonText: { color: t.text.onBrand, fontSize: 13, fontWeight: '800' },
    secondaryButton: { alignItems: 'center', padding: 12 },
    secondaryText: { color: t.text.secondary, fontSize: 12, fontWeight: '700' },
    disabled: { opacity: 0.5 },
    switchAuth: { marginTop: 16, color: t.brand.hover, textAlign: 'center', fontSize: 12, fontWeight: '700' },

    heroCard: { flexDirection: 'row', alignItems: 'center', gap: 14, marginTop: 14, padding: 16, borderRadius: 20, borderWidth: 1, borderColor: t.brand.border, backgroundColor: t.brand.soft },
    heroAvatar: { width: 60, height: 60, alignItems: 'center', justifyContent: 'center', borderRadius: 30, backgroundColor: t.brand.primary },
    heroAvatarText: { color: t.text.onBrand, fontSize: 24, fontWeight: '900' },
    heroName: { color: t.text.primary, fontSize: 18, fontWeight: '800' },
    heroEmail: { marginTop: 1, color: t.text.secondary, fontSize: 12 },
    chipRow: { flexDirection: 'row', flexWrap: 'wrap', gap: 6, marginTop: 8 },
    roleChip: { flexDirection: 'row', alignItems: 'center', gap: 5, paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.surface },
    roleChipAdmin: { borderColor: t.brand.border, backgroundColor: t.brand.soft },
    roleChipText: { color: t.text.secondary, fontSize: 10, fontWeight: '800' },
    roleChipTextAdmin: { color: t.brand.hover },
    segmented: { flexDirection: 'row', gap: 6, marginTop: 12, padding: 4, borderRadius: 999, backgroundColor: t.bg.input, borderWidth: 1, borderColor: t.border.default },
    segment: { flex: 1, flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 6, paddingVertical: 9, borderRadius: 999 },
    segmentActive: { backgroundColor: t.brand.primary },
    segmentText: { color: t.text.secondary, fontSize: 12, fontWeight: '700' },
    segmentTextActive: { color: t.text.onBrand },
    codesBox: { marginTop: 12, padding: 14, borderRadius: 14, borderWidth: 1, borderColor: t.status.warningBorder, backgroundColor: t.status.warningBg },
    codesNote: { color: t.status.warning, fontSize: 12, lineHeight: 18 },
    codesGrid: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 10 },
    codeChip: { paddingHorizontal: 10, paddingVertical: 6, overflow: 'hidden', borderRadius: 8, backgroundColor: t.bg.input, color: t.text.primary, fontSize: 13, letterSpacing: 1, fontWeight: '700' },
    secretBox: { marginTop: 10, padding: 12, overflow: 'hidden', borderRadius: 12, borderWidth: 1, borderColor: t.border.default, backgroundColor: t.bg.input, color: t.text.primary, fontSize: 15, letterSpacing: 1.5, fontWeight: '700', textAlign: 'center' },

    playerScreen: { padding: 18, paddingBottom: 45 },
    playerTitle: { marginTop: 6, color: t.text.primary, fontSize: 28, fontWeight: '900', letterSpacing: -0.8 },
    subtitle: { marginTop: 3, marginBottom: 16, color: t.text.secondary, fontSize: 14 },
    playerFrame: { width: '100%', aspectRatio: 16 / 9, overflow: 'hidden', justifyContent: 'center', borderRadius: 14, backgroundColor: THEME.bg.main, borderWidth: 1, borderColor: t.border.subtle },
    webView: { flex: 1, backgroundColor: THEME.bg.main },
    lyricPanel: { marginTop: 15, padding: 15, borderRadius: 16, backgroundColor: t.bg.surface, borderWidth: 1, borderColor: t.border.subtle },
    lyricLine: { marginTop: 8, padding: 9, borderRadius: 8, color: t.text.muted, fontSize: 13, lineHeight: 19 },
    lyricLineActive: { backgroundColor: t.brand.soft, color: t.brand.hover, fontWeight: '800' },
    licenseText: { marginTop: 12, color: t.text.muted, fontSize: 10 },

    modalBackdrop: { flex: 1, justifyContent: 'flex-end', backgroundColor: 'rgba(0, 0, 0, 0.55)' },
    sheet: { padding: 20, paddingBottom: 30, borderTopLeftRadius: 24, borderTopRightRadius: 24, backgroundColor: t.bg.surface },
    sheetTitle: { color: t.text.primary, fontSize: 18, fontWeight: '800' },
    sheetRow: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', gap: 10, marginTop: 8, padding: 14, borderRadius: 12, borderWidth: 1, borderColor: t.border.subtle, backgroundColor: t.bg.elevated },
    sheetRowText: { flex: 1, color: t.text.primary, fontSize: 14, fontWeight: '700' },

    drawerWrap: { flex: 1, flexDirection: 'row', backgroundColor: 'rgba(0, 0, 0, 0.55)' },
    drawer: { width: '82%', maxWidth: 320, paddingHorizontal: 16, paddingBottom: 12, backgroundColor: t.bg.header, borderRightWidth: 1, borderRightColor: t.border.subtle },
    drawerBackdrop: { flex: 1 },
    drawerHead: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', paddingTop: 12 },
    drawerLabel: { marginTop: 22, marginBottom: 8, marginLeft: 6, color: t.text.muted, fontSize: 10, fontWeight: '800', letterSpacing: 1.6 },
    drawerScroll: { flex: 1 },
    drawerItem: { flexDirection: 'row', alignItems: 'center', gap: 12, minHeight: 46, paddingHorizontal: 12, borderRadius: 12 },
    drawerItemActive: { backgroundColor: t.brand.soft },
    drawerGlyph: { width: 22, textAlign: 'center', color: t.text.muted, fontSize: 17 },
    drawerGlyphActive: { color: t.brand.accent },
    drawerText: { color: t.text.secondary, fontSize: 14, fontWeight: '700' },
    drawerTextActive: { color: t.brand.hover },
    drawerFooter: { paddingTop: 10, borderTopWidth: 1, borderTopColor: t.border.subtle },
    drawerProfile: { flexDirection: 'row', alignItems: 'center', gap: 10, marginTop: 10 },
    drawerProfileName: { color: t.text.primary, fontSize: 14, fontWeight: '800' },
    authScroll: { flexGrow: 1, width: '100%', maxWidth: 520, alignSelf: 'center', paddingHorizontal: 16, paddingTop: 6, paddingBottom: 14 },
    authBack: { flexDirection: 'row', alignItems: 'center', gap: 2, alignSelf: 'flex-start', paddingVertical: 8, paddingRight: 12 },
    authBrand: { flexGrow: 1, alignItems: 'center', justifyContent: 'center', minHeight: 190, paddingVertical: 18 },
    authLogo: { width: 104, height: 104, borderRadius: 28 },
    authWord: { marginTop: 18, color: t.text.primary, fontSize: 42, fontWeight: '900', letterSpacing: -1.6 },
    authTag: { marginTop: 6, color: t.text.muted, fontSize: 10, fontWeight: '800', letterSpacing: 3 },
    authTitle: { color: t.text.primary, fontSize: 22, fontWeight: '800', letterSpacing: -0.4 },
    authSub: { marginTop: 6, marginBottom: 6, color: t.text.secondary, fontSize: 13, lineHeight: 19 },
    busyOverlay: { ...StyleSheet.absoluteFill, alignItems: 'center', justifyContent: 'center', backgroundColor: t.bg.overlay },
  });
}

export default function App() {
  return (
    <>
      <AppMain />
      <SplashOverlay />
    </>
  );
}