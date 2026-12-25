import { PoseLandmarker } from '@mediapipe/tasks-vision';
import ModuleFactory from '@mediapipe/tasks-vision/vision_wasm_module_internal.js';
import wasmBinaryPath from '@mediapipe/tasks-vision/vision_wasm_module_internal.wasm?url';
import modelAssetPath from './pose_landmarker_lite.task?url';

async function iniciar() {
    self.ModuleFactory = ModuleFactory;
    const detector = await PoseLandmarker.createFromOptions(
        { wasmLoaderPath: '', wasmBinaryPath },
        { baseOptions: { modelAssetPath }, runningMode: 'VIDEO', numPoses: 1 },
    );

    self.onmessage = ({ data: { quadro, tempo } }) => {
        try {
            const resultado = detector.detectForVideo(quadro, tempo);
            self.postMessage({ pontos: resultado.landmarks[0] ?? [] });
        } catch {
            self.postMessage({ erro: true });
        } finally {
            quadro.close();
        }
    };
    self.postMessage({ pronto: true });
}

iniciar().catch(() => self.postMessage({ erro: true }));
