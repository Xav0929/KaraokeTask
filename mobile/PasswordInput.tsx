import { useState } from 'react';
import { Pressable, StyleSheet, TextInput, TextInputProps, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';

export default function PasswordInput({ style, ...props }: TextInputProps) {
  const [visible, setVisible] = useState(false);
  const flat = (StyleSheet.flatten(style) || {}) as any;
  const { marginTop, marginBottom, flex, ...inputStyle } = flat;
  const tint = typeof props.placeholderTextColor === 'string' ? props.placeholderTextColor : '#8d8a99';

  return (
    <View style={{ marginTop, marginBottom, flex }}>
      <TextInput
        {...props}
        style={[inputStyle, { paddingRight: 52 }]}
        secureTextEntry={!visible}
        autoCapitalize="none"
        autoCorrect={false}
      />
      <Pressable
        onPress={() => setVisible((v) => !v)}
        hitSlop={8}
        accessibilityRole="button"
        accessibilityLabel={visible ? 'Hide password' : 'Show password'}
        style={s.toggle}
      >
        <Ionicons name={visible ? 'eye-off-outline' : 'eye-outline'} size={20} color={tint} />
      </Pressable>
    </View>
  );
}

const s = StyleSheet.create({
  toggle: { position: 'absolute', right: 4, top: 0, bottom: 0, minWidth: 46, alignItems: 'center', justifyContent: 'center' },
});