import { ComponentProps, useState } from 'react';
import { Pressable, StyleSheet, TextInput, TextInputProps, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';

type Tone = { bg: string; border: string; focus: string; text: string; muted: string };
type Props = TextInputProps & { icon: ComponentProps<typeof Ionicons>['name']; tone: Tone; password?: boolean };

export default function AuthField({ icon, tone, password, ...props }: Props) {
  const [focused, setFocused] = useState(false);
  const [shown, setShown] = useState(false);

  return (
    <View style={[s.wrap, { backgroundColor: tone.bg, borderColor: focused ? tone.focus : tone.border }]}>
      <Ionicons name={icon} size={19} color={focused ? tone.focus : tone.muted} />
      <TextInput
        {...props}
        placeholderTextColor={tone.muted}
        style={[s.input, { color: tone.text }]}
        secureTextEntry={password ? !shown : false}
        autoCapitalize={props.autoCapitalize ?? 'none'}
        onFocus={(e) => { setFocused(true); props.onFocus?.(e); }}
        onBlur={(e) => { setFocused(false); props.onBlur?.(e); }}
      />
      {password ? (
        <Pressable
          onPress={() => setShown((v) => !v)}
          hitSlop={10}
          accessibilityRole="button"
          accessibilityLabel={shown ? 'Hide password' : 'Show password'}
        >
          <Ionicons name={shown ? 'eye-off-outline' : 'eye-outline'} size={20} color={tone.muted} />
        </Pressable>
      ) : null}
    </View>
  );
}

const s = StyleSheet.create({
  wrap: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 52, marginTop: 12, paddingHorizontal: 14, borderRadius: 14, borderWidth: 1.5 },
  input: { flex: 1, height: 50, fontSize: 14 },
});