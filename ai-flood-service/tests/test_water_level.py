import unittest
from app.water_level import gauge_tolerance, measure


class WaterLevelTests(unittest.TestCase):
    def setUp(self):
        self.cal = dict(id='test', top_y=100, bottom_y=300, min_cm=0, max_cm=20, gauge_x=320, width=640, height=480)
        self.objects = [dict(class_name='water_surface', confidence=.9, bbox=[200, 195, 400, 205]),
                        dict(class_name='staff_gauge', confidence=.85, bbox=[310, 100, 330, 300])]

    def test_malformed_numbers_never_produce_measurements(self):
        for value in [True, False, 10**500, float('inf'), float('nan'), 'abc', None]:
            for key in ('min_cm', 'gauge_tolerance_px', 'top_y'):
                self.assertEqual(measure(self.objects, dict(self.cal, **{key: value}))[3],
                                 'CALIBRATION_NOT_CONFIGURED')
            self.assertEqual(measure(self.objects, self.cal, value)[3], 'CONFIDENCE_INVALID')
            for change in [dict(confidence=value), dict(bbox=[value, 195, 400, 205])]:
                self.assertIsNone(measure([dict(self.objects[0], **change), self.objects[1]], self.cal)[0])

    def test_pixel_to_centimeters(self):
        self.assertEqual(measure(self.objects, self.cal), (10.0, .85, 200, None))

    def test_missing_or_ambiguous_reference(self):
        self.assertIsNone(measure(self.objects[:1], self.cal)[0])
        self.assertIsNone(measure(self.objects + self.objects[:1], self.cal)[0])

    def test_low_confidence(self):
        self.objects[0]['confidence'] = .2
        self.assertIsNone(measure(self.objects, self.cal)[0])

    def test_moved_gauge(self):
        self.objects[1]['bbox'][1] = 150
        self.assertEqual(measure(self.objects, self.cal)[3], 'GAUGE_MOVED')

    def test_outside_calibration(self):
        self.objects[0]['bbox'] = [200, 310, 400, 320]
        self.assertEqual(measure(self.objects, self.cal)[3], 'OUTSIDE_CALIBRATION')

    def test_invalid_calibration(self):
        for value in (None, float('nan'), 300):
            self.cal['top_y'] = value
            self.assertIsNone(measure(self.objects, self.cal)[0])

    def test_tolerance_default_and_supported_number_representations(self):
        self.objects[1]['bbox'][1] = 114.5
        self.assertEqual(gauge_tolerance(self.cal), 15)
        self.assertEqual(measure(self.objects, self.cal)[0], 10)
        for value in (15, 14.5, '14.5', '1.45e1'):
            with self.subTest(value=value):
                self.assertGreaterEqual(gauge_tolerance(dict(self.cal, gauge_tolerance_px=value)), 14.5)
                self.assertEqual(measure(self.objects, dict(self.cal, gauge_tolerance_px=value))[0], 10)
        for value in (0, '14.49'):
            with self.subTest(value=value):
                self.assertEqual(measure(self.objects, dict(self.cal, gauge_tolerance_px=value))[3], 'GAUGE_MOVED')

    def test_invalid_tolerance_cannot_be_used_in_measurement(self):
        for value in ('', ' ', -1, '-0.1', float('nan'), float('inf'), '-Infinity',
                      '1e999', None, True, [], {}, 10**1000):
            with self.subTest(value=repr(value)[:20]):
                calibration = dict(self.cal, gauge_tolerance_px=value)
                with self.assertRaises((ValueError, OverflowError)):
                    gauge_tolerance(calibration)
                self.assertEqual(measure(self.objects, calibration), (None, None, None, 'CALIBRATION_NOT_CONFIGURED'))
        invalid_reference = dict(self.cal, gauge_tolerance_px=15, top_y=300)
        self.assertEqual(measure(self.objects, invalid_reference)[3], 'CALIBRATION_NOT_CONFIGURED')

    def test_water_region_is_not_a_waterline(self):
        self.objects[0]['bbox'] = [200, 190, 400, 300]
        self.assertEqual(measure(self.objects, self.cal)[3], 'INVALID_WATERLINE')

    def test_malformed_detection_and_confidence_are_unknown(self):
        self.assertEqual(measure([{'class_name': 'water_surface'}], self.cal)[3], 'REFERENCE_NOT_VISIBLE_OR_AMBIGUOUS')
        self.assertEqual(measure(self.objects, self.cal, float('nan'))[3], 'CONFIDENCE_INVALID')
        self.objects[0]['bbox'] = [400, 200, 100, 205]
        self.assertEqual(measure(self.objects, self.cal)[3], 'REFERENCE_NOT_VISIBLE_OR_AMBIGUOUS')
