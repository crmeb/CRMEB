import { constants, copyFileSync } from 'node:fs';

try {
    copyFileSync(
        new URL('../src/manifest.example.json', import.meta.url),
        new URL('../src/manifest.json', import.meta.url),
        constants.COPYFILE_EXCL
    );
} catch (error) {
    // 保留开发者已配置的应用标识和密钥。
    if (error.code !== 'EEXIST') throw error;
}
