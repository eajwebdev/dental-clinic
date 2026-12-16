// Face detection runs in the browser; the server only receives a 128-number fingerprint and a small photo.
// The library and its models (~7 MB) load only on the pages that use the camera.

import { RefObject, useEffect, useState } from 'react';

type FaceApi = typeof import('@vladmandic/face-api');

const MODELS = '/models/face';
let loading: Promise<FaceApi> | null = null;

export function loadFaceApi(): Promise<FaceApi> {
    loading ??= (async () => {
        const faceapi = await import('@vladmandic/face-api');
        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(MODELS),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODELS),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODELS),
        ]);
        return faceapi;
    })().catch((error) => {
        loading = null;
        throw error;
    });
    return loading;
}

export type FaceRead = { ok: true; descriptor: number[]; photo: string } | { ok: false; problem: string };

/** Reads exactly one face, close enough to the camera to trust. */
export async function readFace(video: HTMLVideoElement): Promise<FaceRead> {
    const faceapi = await loadFaceApi();
    const faces = await faceapi
        .detectAllFaces(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.5 }))
        .withFaceLandmarks()
        .withFaceDescriptors();

    if (faces.length === 0) return { ok: false, problem: 'No face found. Look straight at the camera.' };
    if (faces.length > 1) return { ok: false, problem: 'More than one face. Only one person at a time, please.' };

    const { detection, descriptor } = faces[0];
    if (detection.box.width < video.videoWidth * 0.2) return { ok: false, problem: 'Move closer to the camera.' };
    if (detection.score < 0.7) return { ok: false, problem: 'The face is not clear. Find better light and try again.' };

    return { ok: true, descriptor: Array.from(descriptor, (value) => Math.round(value * 1e6) / 1e6), photo: snapshot(video) };
}

/** A small JPEG of what the camera sees, kept with each clock-in as proof. */
export function snapshot(video: HTMLVideoElement, width = 480): string {
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = Math.round((video.videoHeight / video.videoWidth) * width) || Math.round(width * 0.75);
    canvas.getContext('2d')?.drawImage(video, 0, 0, canvas.width, canvas.height);
    return canvas.toDataURL('image/jpeg', 0.8);
}

export type CameraState = 'starting' | 'ready' | 'denied' | 'insecure' | 'missing' | 'error';

export const CAMERA_PROBLEMS: Record<Exclude<CameraState, 'starting' | 'ready'>, string> = {
    denied: 'Camera access is blocked. Allow the camera for this site in the browser settings, then reload.',
    insecure: 'The camera only works on a secure (https) address.',
    missing: 'No camera found on this device.',
    error: 'The camera could not start. Close other apps using it and reload.',
};

/** Starts the front camera while the component is shown and stops it when it closes. */
export function useCamera(video: RefObject<HTMLVideoElement | null>, enabled = true): CameraState {
    const [state, setState] = useState<CameraState>('starting');

    useEffect(() => {
        if (!enabled) return;
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            setState('insecure');
            return;
        }

        let stream: MediaStream | null = null;
        let stopped = false;
        setState('starting');
        navigator.mediaDevices
            .getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false })
            .then(async (media) => {
                if (stopped) return media.getTracks().forEach((track) => track.stop());
                stream = media;
                if (video.current) {
                    video.current.srcObject = media;
                    await video.current.play().catch(() => undefined);
                }
                setState('ready');
            })
            .catch((error: DOMException) => {
                if (error.name === 'NotAllowedError') setState('denied');
                else if (error.name === 'NotFoundError' || error.name === 'OverconstrainedError') setState('missing');
                else setState('error');
            });

        return () => {
            stopped = true;
            stream?.getTracks().forEach((track) => track.stop());
        };
    }, [video, enabled]);

    return state;
}

export interface Position {
    latitude: number;
    longitude: number;
    accuracy: number;
}

export function currentPosition(): Promise<Position> {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) return reject(new Error('This device cannot share its location.'));
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => resolve({ latitude: coords.latitude, longitude: coords.longitude, accuracy: coords.accuracy }),
            (error) =>
                reject(
                    new Error(
                        error.code === error.PERMISSION_DENIED
                            ? 'Location access is blocked. Allow it for this site in the browser settings.'
                            : 'Could not find your location. Move near a window and try again.',
                    ),
                ),
            { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 },
        );
    });
}
