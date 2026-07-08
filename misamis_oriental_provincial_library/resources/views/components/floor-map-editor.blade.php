@props(['book' => null])

@php
    $targetX = $book ? $book->target_x : null;
    $targetY = $book ? $book->target_y : null;
    $routeData = $book ? $book->route_data : [];
    if (is_string($routeData) && !empty($routeData)) {
        if (str_starts_with($routeData, '[')) {
            $decoded = json_decode($routeData, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $routeData = $decoded;
            } else {
                $routeData = array_map('floatval', explode(',', $routeData));
            }
        } else {
            $routeData = array_map('floatval', explode(',', $routeData));
        }
    } else {
        $routeData = [];
    }
    $routeDataJson = json_encode($routeData);
@endphp

<div x-data="floorMapEditor()" x-init="init()" class="space-y-3">
    <!-- Map container: use viewport height for responsiveness, min-height for small screens -->
    <div id="mapContainer" style="width: 100%; height: 65vh; min-height: 400px; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px;"></div>

    <!-- Larger touch-friendly buttons (padding increased, flex wrap) -->
    <div class="flex flex-wrap justify-between items-center gap-2">
        <div class="text-sm">
            <span class="font-medium">Target point:</span>
            <span x-text="targetText" class="text-indigo-600 font-semibold"></span>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="resetRoute" class="bg-gray-200 text-gray-800 px-4 py-2 rounded-lg text-sm hover:bg-gray-300 active:bg-gray-400 touch-manipulation">Reset Route</button>
            <button type="button" @click="toggleAddMode" x-text="addingWaypoints ? 'Finish Route' : 'Add Waypoint'" class="bg-blue-500 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-600 active:bg-blue-700 touch-manipulation"></button>
            <button type="button" @click="savePoints" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-green-700 active:bg-green-800 touch-manipulation">Save</button>
        </div>
    </div>

    <input type="hidden" name="target_x" x-model="targetX">
    <input type="hidden" name="target_y" x-model="targetY">
    <input type="hidden" name="route_data" x-model="routeDataJson">
</div>

<script>
    function floorMapEditor() {
        return {
            floorLayoutId: null,
            entrance: { x: 0, y: 0 },
            targetX: @json($targetX),
            targetY: @json($targetY),
            routeDataJson: @json($routeDataJson !== '[]' ? $routeDataJson : '[]'),
            stage: null,
            layer: null,
            currentLine: null,
            entranceCircle: null,
            targetCircle: null,
            waypointCircles: [],
            isDragging: false,
            addingWaypoints: false,
            routePoints: [],

            get targetText() {
                if (this.targetX !== null && !isNaN(this.targetX) && this.targetY !== null && !isNaN(this.targetY)) {
                    return `(${Math.round(this.targetX)}, ${Math.round(this.targetY)})`;
                }
                return 'Not set';
            },

            init() {
                console.log('Mobile editor init');
                this.targetX = @json($targetX);
                this.targetY = @json($targetY);
                this.routeDataJson = @json($routeDataJson !== '[]' ? $routeDataJson : '[]');

                const floorSelect = document.getElementById('floor_select');
                if (!floorSelect) {
                    console.error('#floor_select not found');
                    return;
                }
                floorSelect.addEventListener('change', (e) => {
                    this.floorLayoutId = e.target.value;
                    if (this.floorLayoutId) this.loadFloorMap();
                });
                this.floorLayoutId = floorSelect.value;
                if (this.floorLayoutId) this.loadFloorMap();

                // Re-draw on window resize (orientation change)
                window.addEventListener('resize', () => {
                    if (this.stage) {
                        const container = document.getElementById('mapContainer');
                        if (container) {
                            this.stage.width(container.clientWidth);
                            this.stage.height(container.clientHeight);
                            this.layer.draw();
                        }
                    }
                });
            },

            async loadFloorMap() {
                if (!this.floorLayoutId) return;
                try {
                    const res = await fetch(`/api/floor-layouts/${this.floorLayoutId}`);
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    const data = await res.json();
                    this.entrance = { x: data.entrance_x, y: data.entrance_y };

                    const container = document.getElementById('mapContainer');
                    if (!container) return;
                    if (this.stage) this.stage.destroy();

                    const containerWidth = container.clientWidth;
                    const containerHeight = container.clientHeight;

                    this.stage = new Konva.Stage({
                        container: 'mapContainer',
                        width: containerWidth,
                        height: containerHeight,
                    });
                    this.layer = new Konva.Layer();
                    this.stage.add(this.layer);

                    const draw = () => {
                        this.drawEntrance();
                        const loaded = this.loadSavedRoute();
                        if (!loaded && (this.targetX === null || this.targetY === null)) {
                            let dx = this.entrance.x + 50;
                            let dy = this.entrance.y;
                            dx = Math.min(Math.max(dx, 20), this.stage.width() - 20);
                            dy = Math.min(Math.max(dy, 20), this.stage.height() - 20);
                            this.setTarget(dx, dy);
                        } else if (!loaded && this.targetX !== null && this.targetY !== null) {
                            this.drawTarget();
                            this.updateRouteToTarget();
                        }
                        this.layer.draw();
                    };

                    if (data.background_image) {
                        Konva.Image.fromURL(data.background_image, (img) => {
                            img.setAttrs({
                                width: this.stage.width(),
                                height: this.stage.height()
                            });
                            this.layer.add(img);
                            img.moveToBottom();
                            draw();
                        });
                    } else {
                        draw();
                    }

                    // Enable touch events for drag and click
                    this.stage.on('click tap', (e) => {
                        if (this.isDragging) return;
                        const pos = this.stage.getPointerPosition();
                        if (this.addingWaypoints) {
                            this.addWaypoint(pos.x, pos.y);
                        } else {
                            this.setTarget(pos.x, pos.y);
                            this.addingWaypoints = false;
                        }
                    });
                } catch (err) {
                    console.error('loadFloorMap error:', err);
                }
            },

            drawEntrance() {
                if (this.entranceCircle) this.entranceCircle.destroy();
                this.entranceCircle = new Konva.Circle({
                    x: this.entrance.x, y: this.entrance.y, radius: 10,
                    fill: '#10b981', stroke: '#047857', strokeWidth: 2,
                    draggable: true,
                    dragBoundFunc: (pos) => {
                        // Constrain to stage boundaries
                        return {
                            x: Math.min(Math.max(pos.x, 10), this.stage.width() - 10),
                            y: Math.min(Math.max(pos.y, 10), this.stage.height() - 10)
                        };
                    }
                });
                const label = new Konva.Text({
                    x: this.entrance.x + 12, y: this.entrance.y - 8,
                    text: 'Entrance', fontSize: 12, fill: '#047857', fontStyle: 'bold'
                });
                this.entranceCircle.on('dragmove', () => {
                    this.entrance.x = this.entranceCircle.x();
                    this.entrance.y = this.entranceCircle.y();
                    label.x(this.entrance.x + 12);
                    label.y(this.entrance.y - 8);
                    this.updateRoutePointsFromCircles();
                    this.redrawLine();
                });
                this.layer.add(this.entranceCircle);
                this.layer.add(label);
            },

            drawTarget() {
                if (this.targetCircle) this.targetCircle.destroy();
                if (this.targetX !== null && !isNaN(this.targetX) && this.targetY !== null && !isNaN(this.targetY)) {
                    this.targetCircle = new Konva.Circle({
                        x: this.targetX, y: this.targetY, radius: 12,
                        fill: '#f59e0b', stroke: '#b45309', strokeWidth: 3,
                        draggable: true,
                        dragBoundFunc: (pos) => {
                            return {
                                x: Math.min(Math.max(pos.x, 10), this.stage.width() - 10),
                                y: Math.min(Math.max(pos.y, 10), this.stage.height() - 10)
                            };
                        }
                    });
                    this.targetCircle.on('dragmove', () => {
                        this.targetX = this.targetCircle.x();
                        this.targetY = this.targetCircle.y();
                        this.updateRoutePointsFromCircles();
                        this.redrawLine();
                    });
                    this.layer.add(this.targetCircle);
                }
            },

            addWaypoint(x, y) {
                const circle = new Konva.Circle({
                    x: x, y: y, radius: 8,
                    fill: '#3b82f6', stroke: '#1e40af', strokeWidth: 2,
                    draggable: true,
                    dragBoundFunc: (pos) => {
                        return {
                            x: Math.min(Math.max(pos.x, 10), this.stage.width() - 10),
                            y: Math.min(Math.max(pos.y, 10), this.stage.height() - 10)
                        };
                    }
                });
                circle.on('dragmove', () => {
                    this.updateRoutePointsFromCircles();
                    this.redrawLine();
                });
                this.layer.add(circle);
                this.waypointCircles.push(circle);
                this.updateRoutePointsFromCircles();
                this.redrawLine();
            },

            loadSavedRoute() {
                if (!this.routeDataJson || this.routeDataJson === '[]') return false;
                try {
                    let flat;
                    if (typeof this.routeDataJson === 'string') {
                        flat = JSON.parse(this.routeDataJson);
                    } else {
                        flat = this.routeDataJson;
                    }
                    if (!Array.isArray(flat) || flat.length < 4) return false;
                    const points = [];
                    for (let i = 0; i < flat.length; i += 2) {
                        points.push({ x: flat[i], y: flat[i+1] });
                    }
                    if (points.length < 2) return false;

                    this.entrance = points[0];
                    const last = points[points.length - 1];
                    this.targetX = last.x;
                    this.targetY = last.y;

                    for (let c of this.waypointCircles) c.destroy();
                    this.waypointCircles = [];

                    for (let i = 1; i < points.length - 1; i++) {
                        const p = points[i];
                        const circle = new Konva.Circle({
                            x: p.x, y: p.y, radius: 8,
                            fill: '#3b82f6', stroke: '#1e40af', strokeWidth: 2,
                            draggable: true,
                            dragBoundFunc: (pos) => {
                                return {
                                    x: Math.min(Math.max(pos.x, 10), this.stage.width() - 10),
                                    y: Math.min(Math.max(pos.y, 10), this.stage.height() - 10)
                                };
                            }
                        });
                        circle.on('dragmove', () => {
                            this.updateRoutePointsFromCircles();
                            this.redrawLine();
                        });
                        this.waypointCircles.push(circle);
                        this.layer.add(circle);
                    }
                    this.drawTarget();
                    this.updateRoutePointsFromCircles();
                    this.redrawLine();
                    return true;
                } catch (e) {
                    console.error('loadSavedRoute error:', e);
                    return false;
                }
            },

            updateRoutePointsFromCircles() {
                const points = [{ x: this.entrance.x, y: this.entrance.y }];
                for (let c of this.waypointCircles) points.push({ x: c.x(), y: c.y() });
                if (this.targetX !== null && !isNaN(this.targetX)) points.push({ x: this.targetX, y: this.targetY });
                this.routePoints = points;
                const flat = [];
                for (let p of points) flat.push(p.x, p.y);
                this.routeDataJson = JSON.stringify(flat);
            },

            redrawLine() {
                if (this.currentLine) this.currentLine.destroy();
                if (this.routePoints.length < 2) return;
                const flat = [];
                for (let p of this.routePoints) flat.push(p.x, p.y);
                this.currentLine = new Konva.Line({
                    points: flat,
                    stroke: '#ef4444', strokeWidth: 4,
                    lineCap: 'round', lineJoin: 'round',
                });
                this.layer.add(this.currentLine);
                this.layer.draw();
            },

            updateRouteToTarget() {
                if (this.targetX === null || isNaN(this.targetX)) return;
                const points = [this.entrance.x, this.entrance.y, this.targetX, this.targetY];
                this.drawLinePoints(points);
                this.routeDataJson = JSON.stringify(points);
            },

            drawLinePoints(points) {
                if (this.currentLine) this.currentLine.destroy();
                this.currentLine = new Konva.Line({
                    points: points,
                    stroke: '#ef4444', strokeWidth: 4,
                    lineCap: 'round', lineJoin: 'round',
                });
                this.layer.add(this.currentLine);
                this.layer.draw();
            },

            setTarget(x, y) {
                this.targetX = x;
                this.targetY = y;
                this.drawTarget();
                this.updateRoutePointsFromCircles();
                this.redrawLine();
                this.addingWaypoints = false;
            },

            toggleAddMode() {
                this.addingWaypoints = !this.addingWaypoints;
            },

            resetRoute() {
                for (let c of this.waypointCircles) c.destroy();
                this.waypointCircles = [];
                this.updateRoutePointsFromCircles();
                this.redrawLine();
            },

            savePoints() {
                alert('Route saved with ' + (this.routePoints.length - 2) + ' waypoints.');
            }
        };
    }
</script>