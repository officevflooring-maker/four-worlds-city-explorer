# The City Builder at night (public/js/builder.js, "Night"): a picture of the lights of every piece, to lie over its own.
#   public/assets/worlds/{world}/lights-{slug}.webp        240 px wide: lit windows, lamps and fires with their glow
#   public/assets/worlds/{world}/lights-rear-{slug}.webp   the same for the back view of a car
# How it finds them:
#   Windows and doorways: SAM (Segment Anything) finds every shape on a building; a window is one that stands upright and is
#     darker than the wall, or lit, or glass (kind_of). For the older worlds CLIP also says whether it looks like one (is_window).
#     In a big building some stay dark.
#   The Robotic Future lights itself: its blue and yellow lights stay as bright as they are by day (neon). So do the yellow
#     windows of the Green World (lit).
#   LIGHTS below: what that gets wrong, and everything else that shines (lamps, fires, statues lit from below, headlights).
# Usage: first the shapes, once for each new or changed building, then the pictures, then build the site.
#   python tools/make-night.py shapes DIR [world/slug ...]   some minutes a building on the processor; needs torch and
#                                                            transformers with facebook/sam-vit-large and
#                                                            openai/clip-vit-base-patch16 (ComfyUI's Python has them)
#   python tools/make-night.py draw DIR [world/slug ...]     needs Pillow and numpy
import json
import os
import re
import sys
import zlib
import numpy as np
from PIL import Image, ImageDraw, ImageFilter

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))) + '/public'

# Places are in pixels of the 480 px picture.
#   off x0 y0 x1 y1             no window here
#   pane x0 y0 x1 y1 (x y ...)  a window: a box, or its corners
#   glass x0 y0 x1 y1 (x y ...) a church window: it keeps its colors
#   grid x y x y x y x y n m    a glass front, n by m windows, half of them lit
#   lamp x y r (color)          a lamp and its glow
#   face x y rx ry              the lit face of a clock
#   fire x y rx ry              flames
#   flood x y rx ry s (color)   light on whatever is there: the picture as by day, s from 0 to 1
#   up x y half top s           something lit from below, from y up to top
#   beam x y rx ry angle color  a headlight or a tail light
LIGHTS = {
    # Modern Town
    'modern/single-family-house': 'off 110 50 150 100, off 70 300 105 345, off 228 305 252 336, pane 99 157 112 156 112 187 99 190, pane 133 243 147 242 147 283 133 286, pane 305 256 332 250 332 286 305 292',
    'modern/suburban-house': 'off 335 320 362 352, pane 184 173 215 178 215 215 184 210',
    'modern/older-home': 'off 175 25 208 52',
    'modern/apartment-building': 'off 170 38 335 104',
    'modern/residential-tower': 'off 284 100 330 328, off 188 100 204 275, grid 206 88 252 98 250 386 205 370 4 24, grid 256 122 270 119 270 378 256 385 1 22, grid 274 112 288 107 288 368 274 375 1 22, grid 291 119 304 115 304 268 291 275 1 13, grid 192 90 203 88 203 296 192 296 1 17, grid 306 272 318 268 318 322 306 325 1 5',
    'modern/mixed-use-building': 'off 232 58 264 88, off 188 112 224 152, pane 166 292 228 312 228 352 166 336, pane 306 314 408 288 408 328 306 352, pane 283 208 302 203 302 250 283 256, pane 389 189 407 185 407 226 389 231',
    'modern/town-hall': 'face 239 116 12 13, face 261 116 7 13',
    'modern/capitol': 'off 136 310 164 346, off 240 338 280 374',
    'modern/health-clinic': 'off 78 163 102 196, pane 77 222 120 232 120 262 77 254, pane 288 246 350 262 350 306 288 292',
    'modern/clock-tower': 'off 183 106 206 137, off 288 106 310 137, off 278 384 302 416, flood 226 106 13 20 .9 o, flood 271 106 13 20 .9 o, face 215 169 17 19, face 268 169 16 19, lamp 71 324 5, lamp 410 322 5, lamp 250 401 5',
    'modern/lighthouse': 'off 178 84 262 112, lamp 218 70 22 w, flood 218 70 70 50 .7',
    'modern/fire-lookout': 'off 0 0 480 480, lamp 262 128 7, flood 262 150 80 45 .7',
    'modern/public-library': 'off 178 100 208 168, pane 281 210 330 214 330 232 281 236',
    'modern/school': 'face 232 163 15 16',
    'modern/science-center': 'pane 336 306 380 316 428 304 428 338 380 352 336 344',
    'modern/cultural-center': 'off 335 235 390 305',
    'modern/warehouse': 'pane 81 207 156 235 156 270 81 242, pane 309 275 345 260 345 297 309 312, pane 361 245 404 227 404 265 361 284, pane 137 159 212 111 240 113 160 161, pane 202 179 277 132 302 144 225 192, pane 261 209 341 160 366 175 287 223, off 185 290 205 325, off 375 275 410 315',
    'modern/corner-store': 'off 220 116 250 152, pane 304 322 386 298 386 338 304 366, pane 132 186 158 196 158 221 132 210, pane 278 212 322 198 322 226 278 242, pane 347 183 374 174 374 200 347 211',
    'modern/community-center': 'off 266 190 292 318, off 255 312 295 345, off 148 134 175 162',
    'modern/recreation-center': 'off 140 75 185 118, off 295 100 340 142, off 140 290 175 330, off 185 165 325 330, pane 64 187 154 210 154 279 64 252, pane 185 170 254 188 254 330 185 312, pane 267 190 322 180 322 315 275 327, pane 354 245 445 212 445 290 354 319',
    'modern/place-of-worship': 'pane 165 284 182 284 182 316 165 316',
    'modern/gathering-circle': 'fire 258 240 15 20, flood 258 268 130 72 .75 o, lamp 178 137 4, lamp 200 127 4, lamp 222 112 4, lamp 243 97 4, lamp 290 95 4, lamp 313 109 4, lamp 336 127 4, lamp 380 145 4',
    'modern/playground': 'off 120 400 160 425, off 212 220 236 298, off 405 190 430 258',
    'modern/plaza-fountain': 'flood 241 235 118 70 .8 b, flood 241 165 34 78 .95 b',
    'modern/memorial': 'up 242 430 120 10 .8',
    'modern/public-art': 'up 236 430 90 10 .8',
    'modern/park-pond': 'lamp 316 337 5, lamp 393 240 5, flood 316 370 60 32 .6, flood 393 270 60 32 .6, flood 180 245 34 34 .5 b',
    'modern/sports-field': 'flood 246 247 220 140 .85 w, lamp 198 73 7 w, lamp 67 156 7 w, lamp 402 176 7 w, lamp 275 296 7 w',
    'modern/tower-crane': 'lamp 20 21 4 r, lamp 190 51 4 r, lamp 306 158 4 r, lamp 170 124 7, flood 178 130 60 60 .6',
    'modern/stadium': 'off 205 55 245 135, off 40 110 75 220, off 420 105 465 205, off 305 220 335 320, flood 264 250 150 78 .95 w, flood 264 240 230 120 .55 w, lamp 216 68 10 w, lamp 60 141 9 w, lamp 437 129 9 w, lamp 322 246 9 w',
    # Ancient Egypt
    'egypt/pharaohs-palace': 'off 160 180 192 200, off 276 208 290 230, off 404 228 448 262, off 86 310 100 330, off 104 320 122 344, off 230 370 246 393, pane 67 293 73 295 73 316 67 314, pane 77 296 83 298 83 318 77 316, pane 325 367 334 365 334 390 325 392, pane 394 250 398 249 398 295 394 296, fire 181 286 6 9, fire 237 308 6 9, flood 230 270 80 52 .75 o, flood 190 330 60 34 .4 o',
    'egypt/royal-treasury': 'off 240 230 340 345, pane 90 252 98 255 98 270 90 268, pane 108 262 116 265 116 279 108 276, flood 84 340 40 40 .85 o, flood 294 285 52 66 .95 o, flood 226 325 46 58 .65 o, flood 392 292 46 54 .65 o',
    'egypt/temple-gateway': 'off 0 0 480 480, flood 236 262 40 78 .85 o, flood 176 285 36 62 .7 o, flood 281 325 36 62 .7 o, flood 205 350 80 40 .35 o',
    'egypt/hall-of-columns': 'off 0 0 480 480, flood 225 268 95 56 .8 o, flood 275 150 95 40 .6 o, flood 210 330 90 36 .45 o',
    'egypt/twin-colossi': 'off 0 0 480 480, flood 193 250 60 110 .8 o, flood 291 285 60 115 .8 o, flood 240 350 130 46 .5 o',
    'egypt/lotus-pavilion': 'off 0 0 480 480, fire 313 224 6 8, flood 245 220 130 62 .8 o, flood 140 300 85 50 .5 b',
    'egypt/scribe-school': 'off 40 200 122 262, off 228 208 242 238, off 276 250 312 280, pane 130 109 137 111 137 127 130 125, pane 149 113 156 115 156 133 149 131, flood 225 245 105 62 .85 o, flood 372 285 32 44 .7 o, flood 235 105 50 30 .6 o',
    'egypt/house-of-life': 'off 262 345 280 375, off 358 298 372 315, flood 290 125 100 46 .85 o, flood 168 278 36 54 .75 o, flood 368 285 58 50 .85 o',
    'egypt/great-library': 'off 0 0 480 480, flood 275 142 95 38 .95 o, flood 190 250 66 58 .85 o, flood 370 245 60 58 .85 o',
    'egypt/market': 'off 256 106 270 132, off 330 162 350 198, pane 148 160 156 158 156 178 148 180, lamp 64 268 4, lamp 137 260 4, lamp 251 270 5, lamp 375 341 4, lamp 420 215 4, flood 128 285 82 46 .9 o, flood 348 325 76 48 .9 o, flood 226 285 46 50 .8 o, flood 288 128 46 32 .85 o',
    'egypt/granary': 'off 0 0 480 480, lamp 99 172 4, lamp 180 198 4, lamp 262 234 4, lamp 352 262 4, flood 200 280 62 40 .9 o, flood 100 255 60 36 .6 o, flood 340 335 70 40 .6 o',
    'egypt/boat-workshop': 'off 395 335 420 358, pane 378 170 384 172 384 184 378 182, flood 220 215 110 66 .85 o, flood 165 320 90 40 .65 o, lamp 150 178 5, lamp 292 210 5',
    'egypt/caravan-camp': 'off 0 0 480 480, fire 240 284 13 19, flood 240 285 165 85 .95 o',
    'egypt/archery-range': 'off 0 0 480 480, fire 430 242 7 11, flood 305 240 100 66 .85 o, flood 140 280 70 46 .7 o, flood 250 330 60 36 .5 o',
    'egypt/rowing-pool': 'off 0 0 480 480, flood 245 225 105 66 .6 b, flood 205 320 60 36 .5 b, flood 150 155 40 44 .9 o, flood 362 285 46 52 .9 o',
    'egypt/chariot-arena': 'off 0 0 480 480, flood 225 210 175 95 .85 w, flood 356 335 30 50 .85 o, flood 286 375 30 48 .6 o',
    'egypt/feast-hall': 'off 0 0 480 480, fire 219 200 4 7, fire 277 179 4 7, fire 318 189 4 7, fire 344 197 4 7, fire 160 249 4 7, flood 290 205 110 58 .95 o, flood 150 255 52 50 .8 o',
    'egypt/mud-brick-house': 'flood 184 285 30 44 .85 o',
    'egypt/town-house': 'off 130 226 148 256, pane 143 318 152 320 152 333 143 331, pane 184 182 191 181 191 203 184 204, flood 274 104 90 32 .9 o, flood 227 203 13 36 .85 o, flood 194 352 22 46 .7 o, flood 390 355 38 32 .85 o, flood 155 210 38 28 .6 o',
    'egypt/family-house': 'off 212 182 230 208, off 268 202 286 226, off 376 170 394 196, off 134 252 162 276, pane 160 219 169 217 169 242 160 243, pane 317 268 331 265 331 292 317 296, flood 290 155 72 36 .9 o, flood 257 295 20 40 .75 o, flood 205 290 34 30 .5 o',
    'egypt/porch-house': 'off 204 185 232 200, pane 129 171 146 176 146 195 129 190, pane 386 146 396 144 396 180 386 182, flood 238 145 82 34 .9 o, flood 190 295 95 52 .85 o',
    'egypt/village-house': 'pane 215 184 225 187 225 214 215 211, fire 199 272 7 5, flood 200 262 62 40 .85 o, flood 290 132 76 32 .9 o',
    'egypt/courtyard-villa': 'off 382 190 392 204, off 188 274 200 290, off 216 322 228 340, off 324 354 336 372, off 382 336 394 350, flood 250 255 56 38 .7 b, flood 290 195 110 40 .8 o, flood 165 118 54 24 .9 o, flood 345 300 32 50 .7 o, flood 85 250 34 26 .8 o, flood 420 210 28 24 .75 o',
    'egypt/garden-villa': 'off 134 190 146 212, off 294 186 306 200, off 88 320 100 338, flood 270 212 66 50 .9 o, flood 160 270 56 30 .7 b, flood 282 325 62 36 .7 b, flood 142 200 36 34 .9 o, flood 393 298 32 44 .9 o, flood 352 146 42 26 .9 o',
    'egypt/rooftop-house': 'off 194 318 214 334, off 360 268 372 306, flood 285 175 105 42 .95 o, flood 180 335 24 46 .7 o, flood 348 365 70 32 .9 o',
    'egypt/watchtower': 'fire 235 346 6 9, lamp 268 128 5, flood 262 140 66 30 .9 o, flood 215 365 40 40 .5 o',
    'egypt/lifting-lever': 'off 0 0 480 480',
    'egypt/building-materials': 'off 0 0 480 480',
    'egypt/sphinx': 'up 236 215 160 0 .62',
    'egypt/obelisk': 'up 240 430 95 20 .8, flood 240 46 26 26 .8',
    'egypt/cat-statue': 'up 236 440 120 10 .62',
    'egypt/lotus-pool': 'flood 268 240 130 90 .6, fire 118 270 5 7, fire 420 262 5 7',
    'egypt/sailing-boat': 'flood 230 290 130 60 .8, flood 200 180 90 110 .4, lamp 112 236 5, lamp 385 312 5',
    'egypt/papyrus-boat': 'flood 270 260 150 80 .75, lamp 84 160 5',
    'egypt/pyramid': 'up 258 345 180 110 .65, flood 256 150 34 26 1',
    'egypt/lotus-garden': 'off 0 0 480 480, fire 47 214 5 8, fire 136 180 5 8, fire 232 132 5 8, fire 118 264 5 8, fire 172 290 5 8, fire 253 314 5 8, fire 436 212 5 8, flood 345 215 48 52 .8, flood 240 290 150 80 .4',
    'egypt/palm-grove': 'flood 262 320 120 60 .4',
    # Ancient Rome
    'roman/public-baths': 'off 236 222 252 268, flood 281 248 30 48 .9 o, flood 382 262 52 36 .9 o, flood 128 322 48 28 .6 o, flood 337 338 80 38 .55 b',
    'roman/amphitheater': 'off 268 190 279 222, off 58 174 72 190, off 268 296 296 306, off 236 340 260 352, flood 244 170 145 64 .7',
    'roman/circus': 'flood 215 235 120 60 .6, flood 330 160 110 60 .6',
    'roman/gladiator-school': 'fire 157 95 5 7, fire 315 91 5 7, fire 426 163 5 7, fire 62 186 5 7, fire 86 191 5 7, fire 135 239 5 7, fire 222 266 5 7, flood 248 203 125 58 .65, flood 131 322 64 24 .5 o',
    'roman/forum': 'flood 289 169 48 26 .8 o, flood 239 278 36 24 .5 b, flood 454 281 24 28 .7 o, flood 62 248 16 18 .8 o',
    'roman/basilica': 'flood 315 296 42 42 .85 o, flood 368 274 42 42 .85 o, flood 416 251 36 40 .85 o, flood 110 310 60 55 .8 o, flood 175 330 50 45 .7 o',
    'roman/curia': 'off 455 322 472 340, flood 232 248 100 60 .85 o, flood 437 195 30 26 .8 o, fire 20 305 6 7, fire 94 318 6 7, fire 250 354 6 7, fire 345 375 6 7',
    'roman/treasury': 'flood 259 270 78 56 .75 o, flood 60 282 28 30 .85 o',
    'roman/temple': 'off 398 258 412 272, flood 165 163 36 17 .9 o, flood 296 292 105 62 .85 o, flood 105 270 48 36 .7 o, fire 223 353 8 8, fire 424 330 8 8, flood 304 72 32 60 .6',
    'roman/pantheon': 'off 230 80 262 130, off 326 170 342 186, off 303 312 315 342, off 68 312 84 334, flood 264 54 32 13 1 o, flood 165 337 112 48 .85 o',
    'roman/temple-of-vesta': 'fire 240 264 14 20, flood 240 290 78 78 .85 o',
    'roman/mausoleum': 'off 215 225 262 340, flood 241 275 30 58 .8 o, flood 240 270 125 60 .4 o',
    'roman/triumphal-arch': 'off 0 0 480 480, flood 218 300 54 78 .85, flood 330 338 22 42 .75, flood 122 325 20 42 .75, up 240 430 230 60 .35',
    'roman/imperial-palace': 'off 428 248 446 264, off 298 212 310 232, flood 199 247 80 48 .85 o, flood 405 319 58 28 .8 o, flood 240 142 58 17 .75 o, fire 133 280 5 6, fire 238 307 5 6',
    'roman/apartment-block': 'off 202 18 220 34, off 298 46 314 62, off 278 286 326 312, flood 401 360 46 30 .8 o',
    'roman/domus': 'off 168 160 182 188, flood 240 165 88 46 .55 o, flood 187 292 42 46 .7 o',
    'roman/villa': 'flood 150 292 58 40 .7 o, flood 255 240 98 46 .4 o, flood 420 289 34 30 .7 o',
    'roman/farmhouse': 'off 380 74 400 92, pane 116 236 129 279, lamp 166 265 6',
    'roman/shop': 'flood 337 307 88 46 .95 o, flood 131 307 40 36 .85 o, lamp 337 282 4',
    'roman/street-food': 'off 138 44 158 62, off 276 184 306 216, off 190 240 210 268, flood 277 360 52 34 .95 o, flood 349 352 18 38 .8 o',
    'roman/inn': 'off 84 250 100 296, pane 67 176 89 210, pane 64 247 85 285, pane 246 324 268 360, pane 295 324 318 359, lamp 162 289 6, flood 262 172 92 62 .55 o',
    'roman/warehouse': 'off 326 332 345 378, off 192 214 203 246, pane 310 268 329 298, flood 184 217 64 28 .75 o, flood 277 135 98 42 .4 o',
    'roman/school': 'flood 315 277 125 64 .95 o',
    'roman/library': 'off 373 234 394 284, off 317 304 330 340, flood 199 292 64 56 .6 o',
    'roman/records-office': 'flood 240 154 88 34 .95 o, flood 300 307 62 52 .95 o, flood 169 322 48 38 .9 o, flood 405 292 42 36 .9 o',
    'roman/garden': 'off 0 0 480 480, flood 244 240 64 40 .7 b, flood 315 165 105 36 .65 o, flood 150 165 48 42 .65 o',
    'roman/city-walls': 'off 278 164 294 192, off 282 308 314 384, flood 245 85 88 46 .5 o',
    'roman/lighthouse': 'fire 242 26 16 22, flood 242 60 42 36 .8 o, flood 244 82 30 24 .85 o, flood 244 188 64 15 .8 o, flood 172 375 42 30 .8 o',
    'roman/public-fountain': 'flood 245 250 130 100 .75, flood 245 290 100 50 .5 b',
    'roman/victory-column': 'up 243 450 75 0 .8',
    'roman/imperial-statue': 'up 240 460 105 5 .85',
    'roman/aqueduct': 'flood 100 110 60 40 .6, flood 225 160 70 45 .6, flood 372 205 60 45 .6',
    # Medieval Kingdom
    'medieval/royal-castle': 'off 180 184 310 203, off 383 273 432 291, off 52 272 67 288, off 134 136 150 150, off 310 130 338 147, off 338 229 351 241, off 164 259 178 275, off 269 265 283 281, off 244 294 259 309, pane 134 157 140 170, pane 336 154 342 167, pane 136 234 145 250, pane 318 276 324 290, pane 100 216 106 229',
    'medieval/gatehouse': 'off 118 168 132 186, off 342 193 357 212, pane 112 195 120 216, pane 187 177 198 198, pane 376 221 384 241, pane 337 271 346 297, lamp 142 326 6, lamp 274 344 6, flood 229 290 46 44 .5',
    'medieval/watchtower': 'off 0 0 480 480, lamp 249 192 7, flood 249 190 80 46 .75',
    'medieval/great-hall': 'off 42 222 56 236, pane 229 191 239 216, pane 268 191 278 216, pane 114 196 124 216, pane 155 184 166 203, pane 328 177 340 196, pane 379 162 391 180, flood 253 262 36 42 .95 o, flood 384 300 50 24 .85 o, flood 108 296 50 20 .7 o, lamp 199 283 6, lamp 310 292 6, lamp 172 325 6, lamp 157 346 6, lamp 325 340 6, lamp 340 373 6',
    'medieval/abbey': 'off 142 176 161 196, off 170 145 380 225, glass 174 150 185 188, glass 202 154 215 200, glass 234 160 249 210, glass 272 171 287 221, glass 103 170 119 206, glass 392 190 402 236, glass 327 150 365 220, flood 105 292 40 20 .55 o, flood 222 284 52 18 .55 o, lamp 269 385 6, lamp 329 380 6',
    'medieval/chapel': 'off 170 180 375 312, glass 194 194 204 206 208 222 208 252 180 252 180 222 184 206, glass 267 255 283 309, glass 308 237 330 303, glass 348 228 366 226 366 280 351 284',
    'medieval/bell-tower': 'off 142 351 162 361, off 145 220 395 355, glass 178 233 189 243 196 262 196 294 161 294 161 262 167 243, glass 255 295 271 353, glass 291 278 317 352, glass 328 270 353 342, glass 366 268 381 318, lamp 135 345 6, lamp 220 355 6',
    'medieval/village-school': 'lamp 271 282 6, lamp 348 271 6',
    'medieval/scriptorium': 'off 330 180 380 250, flood 90 270 32 62 .95 o, flood 160 274 34 62 .95 o, flood 234 278 34 62 .95 o, flood 366 315 18 46 .95 o, flood 356 145 13 15 .95 o, flood 358 217 27 42 1 o, lamp 307 292 6, lamp 421 270 6, lamp 223 304 3',
    'medieval/university': 'off 374 70 390 152, off 36 186 50 200, off 358 294 372 308, flood 140 165 48 28 .85 o, face 401 136 11 12, flood 313 150 24 46 .95 o, flood 452 236 14 34 .85 o, lamp 295 223 4, lamp 341 216 4, lamp 155 281 5, lamp 253 251 5, lamp 328 259 5, flood 185 356 70 34 .5 o, flood 312 350 60 40 .5 o, flood 150 245 80 34 .4 o',
    'medieval/market-hall': 'off 74 280 96 312, lamp 85 296 6, lamp 191 301 6, lamp 316 304 6, lamp 400 289 6, flood 85 330 42 46 .65, flood 190 345 54 56 .65, flood 315 340 42 52 .65, flood 400 320 32 46 .65',
    'medieval/bakery': 'off 256 214 268 268, off 170 346 187 368, pane 262 141 282 174, lamp 133 304 6, fire 319 348 14 8, flood 255 330 48 34 .75',
    'medieval/guild-hall': 'pane 100 129 114 152, pane 161 142 176 165, pane 210 209 229 236, lamp 247 347 6, lamp 331 335 6',
    'medieval/blacksmith': 'off 378 268 395 290, lamp 79 276 6, fire 270 322 25 18, flood 300 330 95 60 .55 o',
    'medieval/merchants-house': 'lamp 201 330 6',
    'medieval/windmill': 'pane 285 226 295 250, lamp 302 318 6',
    'medieval/farmstead': 'off 350 205 420 245, lamp 223 241 6',
    'medieval/herb-garden': 'off 0 0 480 480, lamp 238 291 6, lamp 332 268 6',
    'medieval/peasant-cottage': 'off 340 300 357 317',
    'medieval/town-house': 'off 299 192 310 238, off 320 186 328 232, off 357 248 376 310, off 300 268 309 333, off 280 321 301 332, off 205 320 230 333, off 300 355 340 412, pane 310 357 325 391, pane 142 206 153 233, lamp 169 367 6, lamp 226 376 6',
    'medieval/tower-house': 'off 287 176 300 192, off 195 195 228 238, pane 206 211 219 240, lamp 184 360 6, lamp 238 368 6',
    'medieval/manor-house': 'off 112 180 142 200, off 294 396 308 412, pane 129 270 146 296, pane 326 139 343 163, lamp 202 286 6, lamp 265 275 6, lamp 266 358 6, lamp 340 341 6',
    'medieval/feast-hall': 'pane 265 151 283 201, pane 199 152 217 198, pane 53 255 69 289, pane 360 266 379 304, pane 405 274 420 300, pane 439 270 454 296, pane 406 338 424 382, flood 232 307 64 88 .95 o, lamp 241 255 5, lamp 277 281 5, lamp 143 367 6, lamp 310 381 6',
    'medieval/kitchen': 'off 270 38 294 60, fire 242 300 22 12, flood 242 290 75 60 .55 o, lamp 116 234 6, lamp 386 260 6',
    'medieval/tournament-field': 'off 0 0 480 480, flood 181 150 60 42 .7 o, flood 137 330 36 42 .6 o, flood 57 285 30 34 .6 o, flood 405 304 34 38 .6 o',
    'medieval/training-yard': 'lamp 217 227 6, lamp 277 210 6',
    'medieval/knight-statue': 'up 240 450 105 5 .75',
    'medieval/market-cross': 'up 240 450 85 10 .7, flood 246 160 16 30 1 o, lamp 246 168 6',
    'medieval/village-well': 'flood 240 330 130 90 .45',
    'medieval/archery-butts': 'lamp 281 181 5, flood 240 220 120 70 .6',
    # Green World
    'green/great-tree-hall': 'off 0 15 262 165, off 262 105 332 150, off 38 150 78 182, lamp 137 176 4, lamp 127 215 4, lamp 305 187 4, lamp 330 196 4, flood 335 345 55 40 .55 o',
    'green/grand-tree-hall': 'off 270 364 290 388, off 60 0 330 100, lamp 205 282 6, lamp 283 285 6, lamp 90 251 5, flood 90 262 34 26 .6 o',
    'green/treetop-village': 'lamp 408 133 5, lamp 67 241 5, lamp 97 364 5, lamp 380 341 5, lamp 232 129 4',
    'green/tree-tower-home': 'off 80 0 235 80, lamp 115 160 4, lamp 157 136 4, lamp 334 110 4, lamp 40 251 4, lamp 61 256 4, lamp 214 219 4, lamp 232 208 4, lamp 268 231 4, lamp 315 237 4, lamp 367 223 4, lamp 416 257 4, lamp 430 245 4, lamp 91 320 4, lamp 169 292 4, lamp 287 313 4',
    'green/hillside-home': 'off 328 92 356 118, lamp 301 244 6, flood 245 270 62 55 .45 o',
    'green/timber-house': 'lamp 43 264 4, lamp 85 264 4, lamp 142 296 4, lamp 112 291 4, lamp 179 289 5, lamp 235 328 4, lamp 98 345 4, lamp 196 375 4, lamp 457 300 4, flood 185 325 55 40 .6 o',
    'green/spire-house': 'off 190 20 345 130, off 176 226 238 247, lamp 244 358 5, lamp 289 365 5',
    'green/green-roof-cottage': 'off 190 264 204 284, lamp 134 352 6, lamp 205 369 6',
    'green/natural-cottage': 'off 138 0 174 42, off 356 148 382 188, lamp 103 322 6',
    'green/leafy-cottage': 'off 388 193 414 224',
    'green/mushroom-cottage': 'lamp 118 262 8',
    'green/wetland-fountain': 'off 0 0 480 480, flood 255 300 72 46 .55 b, flood 245 195 62 44 .5 o',
    'green/garden-court': 'off 0 0 480 480, flood 274 187 72 42 .65 o, flood 120 195 38 32 .7 o, flood 337 292 62 32 .5 b',
    'green/spring-circle': 'off 0 0 480 480, flood 245 225 78 98 .65 b, flood 165 187 52 36 .55 o, flood 345 187 52 36 .55 o',
    'green/waterfall-tower': 'off 0 0 480 480, flood 307 270 38 125 .55 b, flood 292 371 88 32 .5 b, flood 306 131 64 28 .85 o, flood 131 319 28 28 .8 o, lamp 131 312 4',
    'green/gathering-circle': 'off 0 0 480 135, fire 213 284 13 17, lamp 74 209 4, lamp 107 199 4, lamp 133 161 4, lamp 158 193 4, lamp 176 153 4, lamp 184 181 4, lamp 384 216 4, lamp 406 220 4, flood 214 300 125 62 .6 o, flood 251 187 52 36 .6 o',
    'green/wild-grove': 'off 0 0 480 480',
    'green/domed-observatory': 'off 228 30 244 48, off 262 273 276 284, flood 296 90 30 38 .55 o, lamp 168 322 6, lamp 257 331 6, lamp 306 178 5, flood 116 292 42 38 .65 o',
    'green/firefly-tower': 'flood 244 146 56 28 .85 o, lamp 244 140 6, lamp 174 343 6, lamp 112 288 1.6 y, lamp 138 252 1.6 y, lamp 352 268 1.6 y, lamp 332 322 1.6 y, lamp 146 338 1.6 y, lamp 366 306 1.6 y, lamp 122 322 1.6 y, lamp 318 244 1.6 y, lamp 186 410 1.6 y, lamp 300 408 1.6 y',
    'green/tree-library': 'off 298 154 312 170, off 0 0 480 95, flood 247 139 80 44 .95 o, lamp 227 112 5, lamp 297 125 5, lamp 268 152 5, lamp 388 196 5, flood 187 300 27 48 .95 o, lamp 187 262 5',
    'green/treehouse-school': 'lamp 193 343 6, lamp 271 358 6',
    'green/weather-tower': 'lamp 187 344 6, lamp 244 345 6, flood 244 135 48 26 .65 o',
    'green/council-terrace': 'off 0 0 480 480, lamp 169 196 6, lamp 103 227 6, lamp 322 198 6, lamp 376 225 6, flood 240 300 115 52 .55 o',
    'green/forest-palace': 'off 240 30 295 88, off 68 210 98 240, off 68 296 84 352, off 268 370 288 388, flood 251 292 42 34 .45 o',
    'green/forest-gym': 'off 188 8 218 46, lamp 257 211 5, lamp 433 214 5, lamp 420 251 4, flood 277 251 74 48 .75 o',
    'green/canopy-walkway': 'lamp 210 79 5, lamp 282 151 5, lamp 377 182 5, lamp 430 177 5, lamp 442 230 5, lamp 238 253 5, lamp 204 244 5, lamp 248 330 5, lamp 93 346 5',
    'green/open-air-theater': 'off 0 0 480 480, flood 240 274 115 42 .75 w, flood 81 255 34 28 .65 o, flood 403 251 34 28 .65 o, flood 259 94 32 22 .65 o, flood 240 375 38 38 .4 o, flood 157 184 48 18 .55 o, flood 330 184 48 18 .55 o',
    'green/canopy-market': 'lamp 31 187 6, lamp 340 103 6, lamp 288 135 5, lamp 214 161 5, lamp 454 223 6, lamp 139 283 5, flood 120 202 58 28 .9 o, flood 281 176 52 28 .85 o, flood 217 296 74 36 .9 o, flood 379 247 58 32 .9 o',
    'green/market-hall': 'lamp 118 135 5, lamp 187 103 5, lamp 283 130 5, lamp 222 178 5, lamp 384 161 5, lamp 208 307 4, flood 165 367 62 32 .85 o, flood 277 390 52 34 .85 o, flood 375 352 48 30 .85 o, flood 165 281 62 28 .8 o',
    'green/woodworking-workshop': 'lamp 250 253 5, lamp 286 250 5, lamp 457 247 6, flood 296 292 90 58 .9 o',
    'green/building-materials': 'off 0 0 480 480',
    'green/stag-monument': 'off 0 0 480 480, up 240 330 110 20 .7, flood 240 380 130 50 .4',
    'green/deer-statue': 'off 0 0 480 480, up 238 330 100 80 .7',
    'green/living-crane': 'off 0 0 480 480, lamp 187 108 6, lamp 71 177 6, flood 262 150 16 130 1, flood 262 270 60 50 .5',
    'green/flower-meadow': 'off 0 0 480 480, flood 262 240 110 100 .35',
    # Robotic Future
    'future/greenhouse-dome': 'flood 240 212 160 95 .85',
    'future/indoor-farm': 'flood 235 190 150 85 .85',
    'future/airlock-hangar': 'flood 290 215 110 70 .75 b, flood 142 295 34 50 .9, flood 295 300 70 40 .6 b',
    'future/robotics-factory': 'flood 270 215 130 62 .85, flood 280 330 130 70 .8, flood 75 280 50 40 .8',
    'future/storm-shelter': 'flood 290 325 75 55 .8, flood 252 150 50 26 .6',
    'future/launch-pad': 'flood 250 235 75 210 .8 w, flood 170 180 45 150 .5',
    'future/radio-telescope': 'flood 300 115 130 120 .5 w',
    'future/robot-helpers': 'up 235 460 130 5 .6',
    'future/rover-track': 'flood 240 240 200 90 .6 w',
    'future/spaceport': 'flood 243 110 34 120 .85 w',
    # Cars
    'modern/family-car': 'beam 312 319 32 11 24 w, beam 453 277 8 23 12 w, beam 308 372 9 9 0 w, beam 457 334 6 9 0 w, beam 34 161 7 13 0 r',
    'modern/rear-family-car': 'beam 306 299 32 13 12 r, beam 444 261 16 16 0 r, beam 364 214 27 3 -14 r, beam 301 376 13 4 -14 r, beam 454 346 10 5 -25 r',
    'modern/taxi': 'beam 297 324 35 13 5 w, beam 440 299 16 15 0 w, beam 26 185 6 17 0 r, beam 237 130 34 12 -13 y',
    'modern/rear-taxi': 'beam 286 317 20 24 0 r, beam 447 286 13 23 10 r, beam 240 139 36 12 -13 y, beam 325 240 14 3 -10 r',
    'modern/pickup-truck': 'beam 302 318 21 17 0 w, beam 450 286 9 22 0 w, beam 307 367 10 7 0 w, beam 459 331 7 9 0 w, beam 25 173 6 17 0 r',
    'modern/rear-pickup-truck': 'beam 288 320 15 21 0 r, beam 457 288 8 21 0 r, beam 272 158 18 4 -14 r',
    'modern/delivery-van': 'beam 299 323 27 11 20 w, beam 439 300 9 20 0 w, beam 297 385 8 7 0 w, beam 454 356 5 7 0 w, beam 39 195 5 25 0 r',
    'modern/rear-delivery-van': 'beam 291 326 12 32 0 r, beam 444 284 6 29 0 r, beam 369 207 14 4 -12 r, beam 312 399 8 4 -8 r, beam 434 365 6 5 -20 r',
}
COLORS = {'': (1, .84, .5), 'w': (1, .95, .8), 'b': (.8, .95, 1), 'o': (1, .72, .36), 'r': (1, .16, .1), 'y': (1, .86, .45)}
# The light in the windows: electric, and from candles, oil lamps and fires.
BULBS = np.array([[1, .80, .42], [1, .86, .55], [1, .74, .36], [1, .90, .66]], np.float32)
FLAMES = np.array([[1, .70, .30], [1, .76, .38], [1, .64, .25], [1, .80, .46]], np.float32)


def pieces():
    """Every piece of the City Builder: world, kind and slug (the page has to be built)."""
    page = open(ROOT + '/play/city-builder/index.html', encoding='utf-8').read()
    found = []
    for tag in re.findall(r'<button[^>]*class="piece[^>]*>', page):
        a = dict(re.findall(r'data-(\w+)="([^"]*)"', tag))
        found.append((a['src'].split('/')[3], a['kind'], a['code'][1:]))
        if 'rear' in a:
            found.append((a['src'].split('/')[3], 'v', 'rear-' + a['code'][1:]))
    return found


def rank(a, size, flt):
    return np.asarray(Image.fromarray((np.clip(a, 0, 1) * 255).astype(np.uint8)).filter(flt(size))).astype(np.float32) / 255


def blur(a, r): return rank(a, r, ImageFilter.GaussianBlur)
def grow(m, k): return rank(m.astype(np.float32), k * 2 + 1, ImageFilter.MaxFilter) > .5
def ramp(x, a, b): t = np.clip((x - a) / (b - a), 0, 1); return t * t * (3 - 2 * t)


def picture(world, slug):
    im = Image.open(f'{ROOT}/assets/worlds/{world}/{slug}-960.webp').convert('RGBA')
    a = np.asarray(im).astype(np.float32) / 255
    A = a[..., 3]
    C = a[..., :3] * (A[..., None] > .4)
    return im, C, A, C @ np.array([.3, .59, .11], np.float32)


# ---------- The shapes ----------
def find_shapes(folder, todo):
    os.environ['CUDA_VISIBLE_DEVICES'] = ''       # on the processor, so nobody has to wait for the graphics card
    import torch
    from transformers import SamModel
    torch.set_grad_enabled(False)
    model = SamModel.from_pretrained('facebook/sam-vit-large').eval()
    mean, std = (torch.tensor(v).view(3, 1, 1) for v in ([123.675, 116.28, 103.53], [58.395, 57.12, 57.375]))
    for world, kind, slug in todo:
        out = f'{folder}/{world}-{slug}.npz'
        if kind != 'b' or world in ('future', 'heaven') or os.path.exists(out):
            continue
        im, C, A, L = picture(world, slug)
        W, H = im.size
        k = 1024 / max(W, H)
        w, h = round(W * k), round(H * k)
        flat = Image.new('RGBA', im.size, (120, 120, 120, 255))
        flat.alpha_composite(im)
        x = torch.from_numpy(np.asarray(flat.convert('RGB').resize((w, h), Image.BILINEAR)).astype(np.float32)).permute(2, 0, 1)
        x = torch.nn.functional.pad((x - mean) / std, (0, 1024 - w, 0, 1024 - h))[None]
        e = model.get_image_embeddings(x)
        points = np.array([(a, b) for a in range(12, W, 24) for b in range(12, H, 24) if A[b, a] > .9], np.float32) * k
        keep = []
        for i in range(0, len(points), 64):
            q = torch.from_numpy(points[i:i + 64])[None, :, None, :]
            r = model(image_embeddings=e, input_points=q, input_labels=torch.ones(q.shape[:3], dtype=torch.int64), multimask_output=True)
            m, s = r.pred_masks[0], r.iou_scores[0]
            area, firm = (m > 0).sum((-1, -2)), (m > 1).sum((-1, -2)) / (m > -1).sum((-1, -2)).clamp(min=1)
            for a, b in torch.nonzero((s > .78) & (firm > .72) & (area >= 6) & (area < 2600)).tolist():
                keep.append((float(s[a, b]) * float(firm[a, b]), m[a, b].half().numpy()))
        keep.sort(key=lambda z: -z[0])
        seen, done = [], []
        for s, m in keep:                          # every shape once
            b = m > 0
            if any((b & o).sum() > .72 * (b | o).sum() for o in seen):
                continue
            seen.append(b)
            ys, xs = np.nonzero(m > -2)
            done.append((s, ys.min(), ys.max() + 1, xs.min(), xs.max() + 1, m))
        np.savez_compressed(out, s=np.array([d[0] for d in done], np.float32), b=np.array([d[1:5] for d in done], np.int16), size=np.array([W, H, w, h]),
                            **{f'm{n}': np.clip(d[5][d[1]:d[2], d[3]:d[4]] * 8, -127, 127).astype(np.int8) for n, d in enumerate(done)})
        print(world, slug, len(done), 'shapes', flush=True)


def shapes(path, C, A, L):
    """The shapes of a building with what kind_of needs to know about them."""
    z = np.load(path)
    W, H, sw, sh = (int(v) for v in z['size'])
    scale, out = W / sw * 4, []
    for n in range(len(z['s'])):
        y0, y1, x0, x1 = z['b'][n]
        q = np.full((256, 256), -16, np.float32)
        q[y0:y1, x0:x1] = z[f'm{n}'].astype(np.float32) / 8
        ys, xs = np.nonzero(q > 0)
        if len(ys) < 4:
            continue
        y0, y1, x0, x1 = (int(v) for v in (max(0, (ys.min() - 2) * scale), min(H, (ys.max() + 3) * scale), max(0, (xs.min() - 2) * scale), min(W, (xs.max() + 3) * scale)))
        if (y1 - y0) * (x1 - x0) > 90000 or y1 - y0 < 8 or x1 - x0 < 5:
            continue
        m = np.asarray(Image.fromarray(q).resize((1024, 1024), Image.BICUBIC).crop((0, 0, sw, sh)).resize((W, H), Image.BILINEAR))[y0:y1, x0:x1] > 0
        if m.sum() < 45:
            continue
        ys, xs = np.nonzero(m)
        t, b, l, r = ys.min(), ys.max(), xs.min(), xs.max()
        h, w = b - t + 1, r - l + 1
        rows = m[t:b + 1]                         # how straight its left and right sides are
        left, right = rows.argmax(1), m.shape[1] - 1 - rows[:, ::-1].argmax(1)
        ok = rows.any(1)
        straight = [(abs(v[ok] - np.median(v[ok])) <= 1.6 + .02 * h).mean() for v in (left, right)]
        P = 9                                     # the wall around it
        Y0, Y1, X0, X1 = max(0, y0 - P), min(H, y1 + P), max(0, x0 - P), min(W, x1 + P)
        M = np.zeros((Y1 - Y0, X1 - X0), bool)
        M[y0 - Y0:y1 - Y0, x0 - X0:x1 - X0] = m
        wall = grow(M, 8) & ~grow(M, 2) & (A[Y0:Y1, X0:X1] > .9)
        I, K = C[Y0:Y1, X0:X1], L[Y0:Y1, X0:X1]
        inner = M & ~grow(~M, 1) if m.sum() > 150 else M
        inner = inner if inner.any() else M
        v = I[M]
        out.append(dict(n=n, box=(x0 + l, y0 + t, x0 + r + 1, y0 + b + 1), m=rows[:, l:r + 1], area=int(m.sum()), h=h, w=w, fill=m.sum() / (h * w), straight=straight,
                        color=np.median(I[inner], 0), wall=np.median(I[wall], 0) if wall.any() else np.zeros(3), light=float(np.median(K[M])), around=float(np.median(K[wall])) if wall.any() else 0.,
                        glass=((v[:, 2] > v[:, 0] * 1.05) & (v.max(1) < .85) | (v.max(1) < .22)).mean(),
                        green=((v[:, 1] > v[:, 0] * 1.04) & (v[:, 1] > v[:, 2] * 1.12)).mean()))
    return out


# ---------- Is it a window? ----------
YES = ['a window', 'a small window in a wall', 'a window with glass panes', 'a leaded window with a lattice', 'an arched church window', 'a window with wooden shutters',
       'an open dark doorway', 'a dark arched opening in a wall']
NO = ['a stone block', 'a stone wall', 'a plaster wall', 'a wooden beam', 'a wooden post', 'a closed wooden door', 'a flag pole', 'a flag', 'a banner with an emblem',
      'a roof with tiles', 'a chimney', 'a flower box', 'a bush with flowers', 'a tree', 'a barrel', 'a sack', 'a column', 'a stone pillar', 'a fence', 'a statue',
      'a battlement of a castle', 'a cart', 'a table', 'a crate', 'a tile pattern', 'a painted wall decoration', 'stairs', 'a pot', 'a hanging lantern', 'a sign']


def look_at(folder, todo):
    """CLIP looks at every upright shape and says how surely it is a window or an opening (0 to 1)."""
    os.environ['CUDA_VISIBLE_DEVICES'] = ''
    import torch
    from transformers import CLIPModel, CLIPTokenizerFast
    torch.set_grad_enabled(False)
    model, words = (c.from_pretrained('openai/clip-vit-base-patch16') for c in (CLIPModel, CLIPTokenizerFast))
    unit = lambda f: (lambda t: t / t.norm(dim=-1, keepdim=True))(f if torch.is_tensor(f) else f.pooler_output)
    texts = unit(model.eval().get_text_features(**words(['a picture of ' + t for t in YES + NO], padding=True, return_tensors='pt')))
    mean, std = (torch.tensor(v).view(3, 1, 1) for v in ([.48145466, .4578275, .40821073], [.26862954, .26130258, .27577711]))
    for world, kind, slug in todo:
        path = f'{folder}/{world}-{slug}'
        if world == 'modern' or not os.path.exists(path + '.npz') or not os.path.getsize(path + '.npz') or os.path.exists(path + '.json'):
            continue
        im, C, A, L = picture(world, slug)
        flat = Image.new('RGBA', im.size, (150, 155, 165, 255))
        flat.alpha_composite(im)
        out, crops = [], []
        for f in shapes(path + '.npz', C, A, L):
            h, s, v = hsv(f['color'])
            if min(f['straight']) > .45 and .35 < f['h'] / f['w'] < 7 and f['fill'] > .4 and f['green'] < .4 and f['area'] < 26000 \
                    and (f['glass'] > .1 or f['light'] < f['around'] * .92 or 34 < h < 62 and s > .35 and v > .5):
                x0, y0, x1, y1 = f['box']
                r, x, y = max(x1 - x0, y1 - y0) * .8, (x0 + x1) / 2, (y0 + y1) / 2
                c = flat.convert('RGB').crop([round(q) for q in (x - r, y - r, x + r, y + r)]).resize((224, 224), Image.BICUBIC)
                crops.append((torch.from_numpy(np.asarray(c).astype(np.float32) / 255).permute(2, 0, 1) - mean) / std)
                out.append(f['n'])
        p = [q for i in range(0, len(crops), 16)
             for q in (100 * unit(model.get_image_features(pixel_values=torch.stack(crops[i:i + 16]))) @ texts.T).softmax(-1)[:, :len(YES)].sum(-1).tolist()]
        json.dump([[n, round(q, 3)] for n, q in zip(out, p)], open(path + '.json', 'w'))
        print(world, slug, len(p), 'looked at', flush=True)


def hsv(c):
    r, g, b = c
    v = max(c)
    return float(np.degrees(np.arctan2(1.732 * (g - b), 2 * r - g - b)) % 360), float((v - min(c)) / max(v, .02)), float(v)


def is_window(f, world):
    """In the Modern Town kind_of is enough. Elsewhere CLIP has looked at every shape (p), and glass or lamplight behind it helps."""
    if world == 'modern':
        return bool(kind_of(f, world))
    p, (h, s, v) = f.get('p', 0), hsv(f['color'])
    if abs(f['light'] - f['around']) < .09 and f['glass'] < .2 and s < .4:                  # as pale as the wall: a window with the stones around it
        return False
    return p > .93 or p > .5 and f['glass'] > .22 or p > .3 and (kind_of(f, world) in ('dark', 'glass') or 34 < h < 62 and s > .4 and v > .55)


def kind_of(f, world):
    """'dark', 'lit' or 'glass' for a window or doorway, '' for anything else."""
    if min(f['straight']) <= .62 or max(f['straight']) <= .8 or not .3 < f['h'] / f['w'] < 9 or f['fill'] <= .45 or f['green'] > .35:
        return ''
    h, s, v = hsv(f['color'])
    wh, ws, wv = hsv(f['wall'])
    light, around = f['light'], f['around']
    if s > .6 and (h < 16 or h > 335) and v > .3: return ''                                   # red: a banner, a stripe, brick
    if v > .66 and s < .38 and not 170 < h < 260: return ''                                   # pale: a column, a post
    if f['h'] / f['w'] > 5.5 and light > around * .8: return ''
    if world == 'modern' and ws < .2 and wv < .52 and f['area'] < 900: return ''              # something on a flat roof
    if s > .5 and 10 < h < 37 and .36 < v < .8 and light < around * 1.1: return ''            # a wooden door
    if light < around * .84 and light < .5: return 'dark'
    if 24 < h < 62 and s > .36 and v > .5 and light > around * 1.05: return 'lit'
    if 175 < h < 255 and .25 < v < .85 and light < .7: return 'glass'
    return ''


def windows(found, world, off):
    keep = []
    for f in sorted((f for f in found if is_window(f, world)), key=lambda f: f['area']):       # panes rather than the whole window with its bars
        x0, y0, x1, y1 = f['box']
        if any(a <= (x0 + x1) / 4 <= c and b <= (y0 + y1) / 4 <= d for a, b, c, d in off):
            continue
        cover = parts = 0
        for g in keep:
            u0, v0, u1, v1 = g['box']
            X0, Y0, X1, Y1 = max(x0, u0), max(y0, v0), min(x1, u1), min(y1, v1)
            if X0 < X1 and Y0 < Y1:
                both = (f['m'][Y0 - y0:Y1 - y0, X0 - x0:X1 - x0] & g['m'][Y0 - v0:Y1 - v0, X0 - u0:X1 - u0]).sum()
                cover += both
                parts += both > .6 * g['area']
        if not (parts >= 2 and cover > .42 * f['area'] or cover > .8 * f['area']):
            keep.append(f)
    return keep


def pane(v, L):
    """A window from its corners, on the 960 px picture."""
    p = [tuple(q) for q in np.asarray(v).reshape(-1, 2)]
    x0, y0, x1, y1 = (int(f(q[n] for q in p)) for f, n in ((min, 0), (min, 1), (max, 0), (max, 1)))
    m = Image.new('1', (x1 - x0, y1 - y0))
    ImageDraw.Draw(m).polygon([(a - x0, b - y0) for a, b in p], fill=1)
    m = np.asarray(m)
    return dict(box=(x0, y0, x1, y1), m=m, area=int(m.sum()), light=float(np.median(L[y0:y1, x0:x1][m])))


# ---------- The light: two layers are a color for every pixel and how much light falls there ----------
def over(a, b):
    (c1, a1), (c2, a2) = a, b
    al = 1 - (1 - a1) * (1 - a2)
    return (c1 * a1[..., None] + c2 * a2[..., None]) / np.maximum(a1 + a2, 1e-3)[..., None], al


def lit_windows(wins, C, A, L, world, seed):
    H, W = L.shape
    rng = np.random.default_rng(zlib.crc32(seed.encode()))
    col, a = np.zeros((H, W, 3), np.float32), np.zeros((H, W), np.float32)
    colors, dark = (BULBS, .2) if world == 'modern' else (FLAMES, .3)
    many = len(wins) > 14
    for f in sorted(wins, key=lambda f: -f['area']):
        x0, y0, x1, y1 = f['box']
        t = np.clip(.92 + .55 * (L[y0:y1, x0:x1] - f['light']), .55, 1.15)                    # bars and curtains stay visible
        on = .97 if not many or rng.random() > dark else rng.uniform(.16, .4)
        c = colors[rng.choice(4, p=[.5, .25, .15, .1])] * rng.uniform(.93, 1.02)
        col[y0:y1, x0:x1][f['m']] = np.clip(c * (t + np.linspace(-.06, .1, y1 - y0)[:, None])[..., None], 0, 1)[f['m']]
        a[y0:y1, x0:x1][f['m']] = on
    soft = blur(a, .8)
    b1, b2, b3 = blur(a, 5), blur(a, 14), blur(a, 34)
    below = np.zeros_like(a)
    below[26:] = b2[:-26]                         # light falls out of a window onto what is under it
    al = np.maximum(soft, np.clip(b1 * .5 + b2 * .42 + b3 * .5 + below * .28, 0, .62))
    base = colors[2] * np.clip(.55 + .75 * L[..., None] ** .7, 0, 1)
    own = np.stack([blur(col[..., n], .8) for n in range(3)], -1) / np.maximum(blur((a > 0).astype(np.float32), .8), .02)[..., None]
    k = np.clip(soft / np.maximum(al, 1e-3), 0, 1)[..., None]
    return np.clip(own * k + base * (1 - k), 0, 1), al * A


def neon(C, A, L, yellow=True, red=False):
    """What is blue, yellow or red and bright shines by itself."""
    r, g, b = C[..., 0], C[..., 1], C[..., 2]
    v, m = C.max(-1), C.min(-1)
    s, h = (v - m) / np.maximum(v, .02), np.degrees(np.arctan2(1.732 * (g - b), 2 * r - g - b)) % 360
    e = ramp(b - r, .18, .42) * ramp(v, .42, .75) * ((h > 165) & (h < 245))
    e = np.maximum(e, ramp(b - r, .05, .16) * ramp(v, .86, .97) * (m > .6) * ramp(blur(e, 4), .12, .4))
    if yellow:
        y = ramp(v, .74, .92) * ramp(s, .26, .42) * (1 - ramp(s, .74, .86)) * ((h > 28) & (h < 58))
        e = np.maximum(e, y * ramp(blur(y, 3), .12, .42))
    if red:
        e = np.maximum(e, ramp(r, .86, .97) * ramp(s, .55, .7) * ((h < 22) | (h > 345)) * ramp(g, .12, .3))
    return shine(e * A, C, A, L)


def lit(C, A, off):
    """The Green World has its lamps on all day: patches of bright yellow, and the warm light right around them. Not between leaves."""
    r, g, b = C[..., 0], C[..., 1], C[..., 2]
    v, m = C.max(-1), C.min(-1)
    s, h = (v - m) / np.maximum(v, .02), np.degrees(np.arctan2(1.732 * (g - b), 2 * r - g - b)) % 360
    y = ramp(v, .88, .97) * ramp(s, .42, .58) * ramp(h, 42, 47) * (h < 61)
    leaves = blur(((h > 57) & (h < 160) & (s > .3) & (v > .12)).astype(np.float32), 6)
    core = ramp(blur(y, 1.7), .34, .6) * (1 - ramp(leaves, .1, .26))
    for x0, y0, x1, y1 in off:
        core[int(y0 * 2):int(y1 * 2), int(x0 * 2):int(x1 * 2)] = 0
    around = ramp(blur(core, 5), .07, .2) * ramp(v, .42, .75) * ramp(s, .3, .45) * ((h > 22) & (h < 61))
    return np.clip(np.maximum(core * y, around), 0, 1) * A


def shine(e, C, A, L):
    """What shines (e) stays as bright as by day and has a glow around it."""
    own = np.clip(C * 1.12 + .03, 0, 1)
    halo, w = np.zeros_like(C), np.zeros_like(A)
    for size, part in ((6, .55), (16, .55), (38, .6)):
        w += part * blur(e, size)
        halo += part * np.stack([blur(own[..., n] * e, size) for n in range(3)], -1)
    halo /= np.maximum(w, 1e-3)[..., None]
    halo /= np.maximum(halo.max(-1, keepdims=True), .3)
    soft = blur(e, .8)
    al = np.maximum(soft, np.clip(w, 0, .6) * np.clip(.5 + .8 * L ** .7, 0, 1))
    k = np.clip(soft / np.maximum(al, 1e-3), 0, 1)[..., None]
    return np.clip(own * k + halo * (1 - k), 0, 1), al * A


def extras(rules, C, A, L):
    """The lamps, fires and floodlights of LIGHTS."""
    H, W = A.shape
    k = max(W, H) / 480
    y, x = np.mgrid[:H, :W].astype(np.float32) / k
    solid = np.clip(blur((A > .5).astype(np.float32), 2.5 * k), 0, 1)
    out = np.zeros_like(C), np.zeros_like(A)
    day = lambda c: np.clip(C * np.array(c, np.float32) * 1.12, 0, 1)
    for what, v, c in rules:
        tint = COLORS[c]
        if what == 'flood':
            d = np.sqrt(((x - v[0]) / v[2]) ** 2 + ((y - v[1]) / v[3]) ** 2)
            out = over(out, (day([(1 + q) / 2 for q in tint]), v[4] * (1 - ramp(d, .35, 1.15)) * A))
        elif what == 'up':
            side, far = np.abs(x - v[0]) / v[2], np.clip((v[1] - y) / (v[1] - v[3]), -.2, 1.4)
            out = over(out, (day([(1 + q) / 2 for q in COLORS['']]), v[4] * (1 - ramp(side, .6, 1.3)) * np.clip(1 - .62 * far, 0, 1) * (1 - ramp(-far, .02, .2)) * A))
        elif what == 'lamp':
            d = np.sqrt((x - v[0]) ** 2 + (y - v[1]) ** 2) / v[2]
            glow = np.exp(-(d / 2.1) ** 2) * .85 + np.exp(-(d / 5.5) ** 2) * .3
            out = over(out, (np.ones_like(C) * np.array(tint, np.float32), np.clip(np.maximum(1 - ramp(d, .75, 1.15), glow), 0, 1) * solid))
        elif what == 'face':
            d = np.sqrt(((x - v[0]) / v[2]) ** 2 + ((y - v[1]) / v[3]) ** 2)
            out = over(out, (np.ones_like(C) * np.array(COLORS[''], np.float32), np.exp(-(d / 1.9) ** 2) * .6 * solid))
            out = over(out, (np.clip(C ** .8 * np.array([1.12, 1.06, .9], np.float32), 0, 1), (1 - ramp(d, .88, 1.05)) * A))
        elif what == 'fire':
            d = np.sqrt(((x - v[0]) / v[2]) ** 2 + ((y - v[1]) / v[3]) ** 2)
            heat = (1 - ramp(d, .1, 1.1))[..., None]
            flame = np.array([1, .5, .12], np.float32) * (1 - heat) + np.array([1, .93, .62], np.float32) * heat
            out = over(out, (day((1, .8, .5)), .7 * np.exp(-(d / 5) ** 2) * A))
            edge = ramp(np.minimum(np.minimum(x, W / k - x), np.minimum(y, H / k - y)), 0, 30)    # no glow is cut off at the picture's edge
            out = over(out, (flame, np.clip(np.maximum(1 - ramp(d, .8, 1.25), np.exp(-(d / 1.8) ** 2) * .65), 0, 1) * edge))
        elif what == 'beam':
            t = np.radians(v[4])
            u, w = (x - v[0]) * np.cos(t) + (y - v[1]) * np.sin(t), -(x - v[0]) * np.sin(t) + (y - v[1]) * np.cos(t)
            core = np.clip((1.15 - (u / v[2]) ** 2 - (w / v[3]) ** 2) / .35, 0, 1)
            size = max(v[2], v[3]) * .45 + min(v[2], v[3]) * 1.1
            halo = np.exp(-(np.sqrt((x - v[0]) ** 2 + (y - v[1]) ** 2) / (size * 1.5 + 5)) ** 2) * .7
            out = over(out, (np.ones_like(C) * np.array(tint, np.float32), np.maximum(core, halo) * solid))
    return out


def rules_of(key):
    out = []
    for r in LIGHTS.get(key, '').split(','):
        r = r.split()
        if r:
            c = r.pop() if r[-1] in COLORS else ''
            out.append((r[0], [float(v) for v in r[1:]], c))
    return out


def draw(folder, world, kind, slug):
    im, C, A, L = picture(world, slug)
    rules, light = rules_of(f'{world}/{slug}'), None
    if world == 'future':
        light = neon(C, A, L, kind != 'v', kind == 'v')
    elif kind == 'b' and os.path.exists(f'{folder}/{world}-{slug}.npz') and os.path.getsize(f'{folder}/{world}-{slug}.npz'):
        seen = f'{folder}/{world}-{slug}.json'
        seen = dict(json.load(open(seen))) if os.path.exists(seen) else {}
        found = [dict(f, p=seen.get(f['n'], 0)) for f in shapes(f'{folder}/{world}-{slug}.npz', C, A, L)]
        wins = windows(found, world, [v for what, v, c in rules if what == 'off'])
        if world == 'green':
            e = lit(C, A, [v for what, v, c in rules if what == 'off'])
            wins = [f for f in wins if e[f['box'][1]:f['box'][3], f['box'][0]:f['box'][2]][f['m']].mean() < .16]
            light = shine(e, C, A, L) if e.max() > .3 else None
        for what, v, c in rules:
            if what == 'pane':
                v = [v[0], v[1], v[2], v[1], v[2], v[3], v[0], v[3]] if len(v) == 4 else v
                wins.append(pane(np.array(v) * 2, L))
        rng = np.random.default_rng(zlib.crc32(slug.encode()))
        for what, v, c in rules:
            if what == 'grid':
                p, (n, m) = np.array(v[:8]).reshape(4, 2) * 2, (int(q) for q in v[8:])
                at = lambda a, b: (p[0] * (1 - a) + p[1] * a) * (1 - b) + (p[3] * (1 - a) + p[2] * a) * b
                for a in range(n):
                    for b in range(m):
                        if rng.random() < .5:
                            wins.append(pane(np.concatenate([at((a + s) / n, (b + t) / m) for s, t in ((.1, .16), (.9, .16), (.9, .84), (.1, .84))]), L))
        if wins:
            glow = lit_windows(wins, C, A, L, world, world + slug)
            light = over(light, glow) if light else glow
        panes = [pane(np.array([v[0], v[1], v[2], v[1], v[2], v[3], v[0], v[3]] if len(v) == 4 else v) * 2, L) for what, v, c in rules if what == 'glass']
        if panes:
            m = np.zeros_like(A)
            for f in panes:
                x0, y0, x1, y1 = f['box']
                m[y0:y1, x0:x1][f['m']] = 1
            own = np.clip(C ** .7 * 1.15, 0, 1) * np.array([1, .95, .85], np.float32)
            glow = np.clip(np.maximum(blur(m * ramp(C.max(-1) - C.min(-1), .12, .35), 1), blur(m, 12) * .5), 0, 1) * A
            light = over(light, (own, glow)) if light else (own, glow)
    more = [r for r in rules if r[0] not in ('off', 'pane', 'glass')]
    if more:
        light = over(light, extras(more, C, A, L)) if light else extras(more, C, A, L)
    return im, light


def small(light, width=240):
    col, al = light
    h = round(al.shape[0] * width / al.shape[1])
    p = np.dstack([col * al[..., None], al])
    ch = [np.asarray(Image.fromarray(p[..., n]).resize((width, h), Image.BOX)) for n in range(4)]
    a = np.clip(ch[3], 0, 1)
    rgb = np.stack(ch[:3], -1) / np.maximum(a, 1e-3)[..., None]
    return Image.fromarray((np.dstack([np.clip(rgb, 0, 1), a]) * 255 + .5).astype(np.uint8), 'RGBA')


if __name__ == '__main__':
    what, folder, only = sys.argv[1], sys.argv[2], sys.argv[3:]
    todo = [p for p in pieces() if p[1] in 'btv' and p[0] != 'heaven' and (not only or f'{p[0]}/{p[2]}' in only or p[0] in only)]
    if what == 'shapes':
        os.makedirs(folder, exist_ok=True)
        find_shapes(folder, todo)
        look_at(folder, todo)
    else:
        for world, kind, slug in todo:
            if world != 'future' and (kind == 't' or kind == 'v' and world != 'modern'):
                continue
            light = draw(folder, world, kind, slug)[1]
            out = f'{ROOT}/assets/worlds/{world}/lights-{slug}.webp'
            if light and light[1].max() > .1:
                small(light).save(out, quality=70, method=6, alpha_quality=100)
                print(world, slug, os.path.getsize(out), flush=True)
            elif os.path.exists(out):
                os.remove(out)
